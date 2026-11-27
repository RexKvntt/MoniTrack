<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\CalendarEvent;
use DateTimeImmutable;
use DateTimeZone;

final class CalendarController
{
    private const EVENT_TYPES = ['Reminder', 'Bill', 'Other'];

    public function index(): void
    {
        $this->requireAuthentication();
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
        View::render('calendar/index', [
            'initialMonth' => $today->format('Y-m'),
            'today' => $today->format('Y-m-d'),
            'csrfToken' => csrf_token(),
            'message' => flash('success'),
        ]);
    }

    public function events(): void
    {
        $this->requireAuthentication();
        $rangeStart = trim((string) ($_GET['start'] ?? ''));
        $rangeEnd = trim((string) ($_GET['end'] ?? ''));
        if (!valid_date($rangeStart) || !valid_date($rangeEnd)) {
            $this->json(['error' => 'Provide valid start and end dates.'], 422);
        }

        $start = new DateTimeImmutable($rangeStart, new DateTimeZone('Asia/Manila'));
        $end = new DateTimeImmutable($rangeEnd, new DateTimeZone('Asia/Manila'));
        if ($end <= $start || $start->diff($end)->days > 62) {
            $this->json(['error' => 'Choose a date range of up to 62 days.'], 422);
        }

        $this->json([
            'events' => CalendarEvent::eventsForRange(
                Auth::user()['user_id'],
                $rangeStart,
                $rangeEnd
            ),
        ]);
    }

    public function createReminder(): void
    {
        $this->requireAuthentication();
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
        $this->showReminderForm(null, [
            'title' => '',
            'description' => '',
            'event_date' => $today->format('Y-m-d'),
            'event_type' => 'Reminder',
        ], []);
    }

    public function storeReminder(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $data = $this->reminderInput();
        $errors = $this->validateReminder($data);
        if ($errors !== []) {
            $this->showReminderForm(null, $data, $errors);
            return;
        }

        CalendarEvent::createForUser(Auth::user()['user_id'], $data);
        flash('success', 'Calendar reminder created.');
        redirect('/calendar');
    }

    public function editReminder(): void
    {
        $this->requireAuthentication();
        $eventId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($eventId === false || $eventId === null) {
            $this->notFound();
        }
        $event = CalendarEvent::findReminderForUser((int) $eventId, Auth::user()['user_id']);
        if ($event === null) {
            $this->notFound();
        }
        $this->showReminderForm($event, $event, []);
    }

    public function updateReminder(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $userId = Auth::user()['user_id'];
        $eventId = filter_var($_POST['calendar_event_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($eventId === false || $eventId === null) {
            $this->notFound();
        }
        $event = CalendarEvent::findReminderForUser((int) $eventId, $userId);
        if ($event === null) {
            $this->notFound();
        }

        $data = $this->reminderInput();
        $errors = $this->validateReminder($data);
        if ($errors !== []) {
            $data['calendar_event_id'] = (int) $eventId;
            $this->showReminderForm($event, $data, $errors);
            return;
        }

        CalendarEvent::updateReminderForUser((int) $eventId, $userId, $data);
        flash('success', 'Calendar reminder updated.');
        redirect('/calendar');
    }

    public function deleteReminder(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $eventId = filter_var($_POST['calendar_event_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($eventId === false || $eventId === null
            || !CalendarEvent::deleteReminderForUser((int) $eventId, Auth::user()['user_id'])) {
            $this->notFound();
        }
        flash('success', 'Calendar reminder deleted.');
        redirect('/calendar');
    }

    private function reminderInput(): array
    {
        return [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'event_date' => trim((string) ($_POST['event_date'] ?? '')),
            'event_type' => (string) ($_POST['event_type'] ?? ''),
        ];
    }

    private function validateReminder(array $data): array
    {
        $errors = [];
        if ($data['title'] === '' || mb_strlen($data['title']) > 150) {
            $errors['title'] = 'Enter a reminder title of up to 150 characters.';
        }
        if (mb_strlen($data['description']) > 5000) {
            $errors['description'] = 'Use a description of up to 5,000 characters.';
        }
        if (!valid_date($data['event_date'])) {
            $errors['event_date'] = 'Enter a valid event date.';
        }
        if (!in_array($data['event_type'], self::EVENT_TYPES, true)) {
            $errors['event_type'] = 'Choose Reminder, Bill, or Other.';
        }
        return $errors;
    }

    private function showReminderForm(?array $event, array $values, array $errors): void
    {
        View::render('calendar/reminder_form', [
            'event' => $event,
            'values' => $values,
            'errors' => $errors,
            'eventTypes' => self::EVENT_TYPES,
        ]);
    }

    private function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        exit;
    }

    private function requireAuthentication(): void
    {
        if (!Auth::check()) {
            redirect('/login');
        }
    }

    private function notFound(): never
    {
        http_response_code(404);
        View::render('errors/not_found');
        exit;
    }
}
