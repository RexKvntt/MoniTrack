<?php

declare(strict_types=1);

namespace App\Models;

require_once dirname(__DIR__) . '/controllers/calendarController.php';

use App\Controllers\CalendarController;
use DateTimeImmutable;
use DateTimeZone;

final class CalendarModel
{
    private const EVENT_TYPES = ['Reminder','Bill','Other'];
    private CalendarController $controller;

    public function __construct(?CalendarController $controller = null) { $this->controller = $controller ?? new CalendarController(); }
    public function pageData(): array
    {
        $today = new DateTimeImmutable('today',new DateTimeZone('Asia/Manila'));
        return ['initialMonth'=>$today->format('Y-m'),'today'=>$today->format('Y-m-d'),'csrfToken'=>csrf_token(),'message'=>flash('success')];
    }
    public function events(int $userId, string $start, string $end): array
    {
        if (!valid_date($start) || !valid_date($end)) return ['error'=>'Provide valid start and end dates.','status'=>422];
        $from = new DateTimeImmutable($start,new DateTimeZone('Asia/Manila')); $to = new DateTimeImmutable($end,new DateTimeZone('Asia/Manila'));
        if ($to <= $from || $from->diff($to)->days > 62) return ['error'=>'Choose a date range of up to 62 days.','status'=>422];
        return ['events'=>$this->controller->eventsForRange($userId,$start,$end)];
    }
    public function eventsFromRequest(int $userId): array
    {
        return $this->events($userId, trim((string)($_GET['start'] ?? '')), trim((string)($_GET['end'] ?? '')));
    }
    public function reminderForm(int $userId, ?int $eventId = null): ?array
    {
        $event = $eventId === null ? null : $this->controller->findReminderForUser($eventId,$userId);
        if ($eventId !== null && $event === null) return null;
        $today = new DateTimeImmutable('today',new DateTimeZone('Asia/Manila'));
        return ['event'=>$event,'values'=>$event ?? ['title'=>'','description'=>'','event_date'=>$today->format('Y-m-d'),'event_type'=>'Reminder'],'errors'=>[],'eventTypes'=>self::EVENT_TYPES];
    }
    public function editReminderForm(int $userId): ?array
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $id === false || $id === null ? null : $this->reminderForm($userId, (int)$id);
    }
    public function saveReminder(int $userId, bool $update = false): array
    {
        require_csrf();
        $data = ['title'=>trim((string)($_POST['title'] ?? '')),'description'=>trim((string)($_POST['description'] ?? '')),'event_date'=>trim((string)($_POST['event_date'] ?? '')),'event_type'=>(string)($_POST['event_type'] ?? '')];
        $id = $update ? filter_var($_POST['calendar_event_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) : null;
        $existing = $update && $id ? $this->controller->findReminderForUser((int)$id,$userId) : null;
        if ($update && ($id === false || $id === null || $existing === null)) return ['not_found'=>true];
        $errors=[];
        if ($data['title']==='' || mb_strlen($data['title'])>150) $errors['title']='Enter a reminder title of up to 150 characters.';
        if (mb_strlen($data['description'])>5000) $errors['description']='Use a description of up to 5,000 characters.';
        if (!valid_date($data['event_date'])) $errors['event_date']='Enter a valid event date.';
        if (!in_array($data['event_type'],self::EVENT_TYPES,true)) $errors['event_type']='Choose Reminder, Bill, or Other.';
        if ($errors !== []) { $data['calendar_event_id']=$id; return ['invalid'=>true,'event'=>$existing,'values'=>$data,'errors'=>$errors,'eventTypes'=>self::EVENT_TYPES]; }
        if ($update) $this->controller->updateReminderForUser((int)$id,$userId,$data); else $this->controller->createReminderForUser($userId,$data);
        return ['success'=>$update?'Calendar reminder updated.':'Calendar reminder created.'];
    }
    public function deleteReminder(int $userId): bool
    {
        require_csrf();
        $id=filter_var($_POST['calendar_event_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        return $id!==false && $id!==null && $this->controller->deleteReminderForUser((int)$id,$userId);
    }
}
