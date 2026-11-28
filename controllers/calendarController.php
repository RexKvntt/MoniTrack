<?php

declare(strict_types=1);

namespace App\Controllers;

require_once dirname(__DIR__) . '/config/Database.php';

use App\Models\RecurringExpense;

final class CalendarController extends \Database
{
    public function __construct()
    {
        parent::__construct();
        $this->connect();
    }

    public function eventsForRange(int $userId, string $rangeStart, string $rangeEnd): array
    {
        $events = [];
        $transactions = $this->conn->prepare(
            'SELECT t.transaction_id, t.transaction_type, t.amount, t.transaction_date, t.description, c.category_name
             FROM transactions t JOIN categories c ON c.category_id = t.category_id AND c.user_id = t.user_id
             WHERE t.user_id = :user_id AND t.transaction_date >= :range_start AND t.transaction_date < :range_end
             ORDER BY t.transaction_date, t.transaction_id'
        );
        $transactions->execute(['user_id' => $userId, 'range_start' => $rangeStart, 'range_end' => $rangeEnd]);
        foreach ($transactions->fetchAll() as $row) {
            $description = trim((string) ($row['description'] ?? ''));
            $events[] = $this->event('transaction-' . $row['transaction_id'], 'transactions',
                $row['transaction_type'] . ' · ' . ($description !== '' ? $description : $row['category_name']),
                $row['transaction_date'], 'Category: ' . $row['category_name'], (float) $row['amount'],
                '/views/edit_transaction.php?id=' . (int) $row['transaction_id'], 'Transaction');
        }

        $goals = $this->conn->prepare(
            'SELECT goal_id, goal_name, target_amount, target_date FROM savings_goals
             WHERE user_id = :user_id AND target_date >= :range_start AND target_date < :range_end ORDER BY target_date, goal_name'
        );
        $goals->execute(['user_id' => $userId, 'range_start' => $rangeStart, 'range_end' => $rangeEnd]);
        foreach ($goals->fetchAll() as $row) {
            $events[] = $this->event('goal-' . $row['goal_id'], 'savings-goals', $row['goal_name'] . ' · Target date',
                $row['target_date'], 'Savings goal target', (float) $row['target_amount'], '/views/edit_savings_goal.php?id=' . (int) $row['goal_id'], 'Savings Goal');
        }

        $contributions = $this->conn->prepare(
            'SELECT sc.contribution_id, sc.amount, sc.contribution_date, sg.goal_name FROM savings_contributions sc
             JOIN savings_goals sg ON sg.goal_id = sc.goal_id AND sg.user_id = sc.user_id
             WHERE sc.user_id = :user_id AND sc.contribution_date >= :range_start AND sc.contribution_date < :range_end
             ORDER BY sc.contribution_date, sc.contribution_id'
        );
        $contributions->execute(['user_id' => $userId, 'range_start' => $rangeStart, 'range_end' => $rangeEnd]);
        foreach ($contributions->fetchAll() as $row) {
            $events[] = $this->event('contribution-' . $row['contribution_id'], 'savings-contributions', 'Contribution · ' . $row['goal_name'],
                $row['contribution_date'], 'Savings contribution to ' . $row['goal_name'], (float) $row['amount'], '/views/savings.php', 'Savings Contribution');
        }

        $budgets = $this->conn->prepare(
            'SELECT b.budget_id, b.start_date, b.end_date, b.budget_amount, c.category_name FROM budgets b
             JOIN categories c ON c.category_id = b.category_id AND c.user_id = b.user_id
             WHERE b.user_id = :user_id AND ((b.start_date >= :ss AND b.start_date < :se) OR (b.end_date >= :es AND b.end_date < :ee))
             ORDER BY b.start_date, b.budget_id'
        );
        $budgets->execute(['user_id' => $userId, 'ss' => $rangeStart, 'se' => $rangeEnd, 'es' => $rangeStart, 'ee' => $rangeEnd]);
        foreach ($budgets->fetchAll() as $row) {
            foreach (['start' => ['start_date', 'Budget begins · ', 'Budget period begins', 'Budget Start'], 'end' => ['end_date', 'Budget ends · ', 'Budget period ends', 'Budget End']] as $kind => [$dateKey, $title, $description, $type]) {
                $date = $row[$dateKey];
                if ($date >= $rangeStart && $date < $rangeEnd) {
                    $events[] = $this->event('budget-' . $kind . '-' . $row['budget_id'], 'budgets', $title . $row['category_name'],
                $date, $description, (float) $row['budget_amount'], '/views/edit_budget.php?id=' . (int) $row['budget_id'], $type);
                }
            }
        }

        $recurrences = (new RecurringExpenseController($this->conn))->activeSchedulesForRange($userId, $rangeStart, $rangeEnd);
        foreach ($recurrences as $row) {
            $description = trim((string) ($row['description'] ?? ''));
            $name = $description !== '' ? $description : $row['category_name'];
            $dates = RecurringExpense::occurrenceDatesBetween($row['frequency'], (int) $row['interval_count'], $row['next_due_date'],
                $row['end_date'], RecurringExpense::isActive($row['is_active']), $rangeStart, $rangeEnd);
            foreach ($dates as $date) {
                $events[] = $this->event('recurring-' . $row['source_transaction_id'] . '-' . $date, 'recurring-expenses', 'Expected payment · ' . $name,
                    $date, RecurringExpense::frequencyLabel($row['frequency'], (int) $row['interval_count']) . ' · ' . $row['category_name'] . ' · Estimate',
                    (float) $row['amount'], '/views/edit_transaction.php?id=' . (int) $row['source_transaction_id'], 'Expected Expense');
            }
        }

        $reminders = $this->conn->prepare(
            'SELECT calendar_event_id, title, description, event_date, event_type FROM calendar_events
             WHERE user_id = :user_id AND event_date >= :range_start AND event_date < :range_end ORDER BY event_date, calendar_event_id'
        );
        $reminders->execute(['user_id' => $userId, 'range_start' => $rangeStart, 'range_end' => $rangeEnd]);
        foreach ($reminders->fetchAll() as $row) {
            $event = $this->event('reminder-' . $row['calendar_event_id'], 'personal-reminders', $row['title'], $row['event_date'],
                $row['description'] ?? '', null, null, $row['event_type']);
            $event['reminder_id'] = (int) $row['calendar_event_id'];
            $event['edit_path'] = '/views/edit_reminder.php?id=' . (int) $row['calendar_event_id'];
            $event['delete_path'] = '/views/delete_reminder.php';
            $events[] = $event;
        }

        usort($events, static fn (array $a, array $b): int => [$a['date'], $a['category'], $a['title']] <=> [$b['date'], $b['category'], $b['title']]);
        return $events;
    }

    public function createReminderForUser(int $userId, array $data): int
    {
        $statement = $this->conn->prepare('INSERT INTO calendar_events (user_id, title, description, event_date, event_type) VALUES (:user_id, :title, :description, :event_date, :event_type) RETURNING calendar_event_id');
        $statement->execute(['user_id' => $userId, 'title' => $data['title'], 'description' => $data['description'] !== '' ? $data['description'] : null, 'event_date' => $data['event_date'], 'event_type' => $data['event_type']]);
        return (int) $statement->fetchColumn();
    }

    public function findReminderForUser(int $eventId, int $userId): ?array
    {
        $statement = $this->conn->prepare('SELECT calendar_event_id, title, description, event_date, event_type FROM calendar_events WHERE calendar_event_id = :event_id AND user_id = :user_id');
        $statement->execute(['event_id' => $eventId, 'user_id' => $userId]);
        return $statement->fetch() ?: null;
    }

    public function updateReminderForUser(int $eventId, int $userId, array $data): bool
    {
        $statement = $this->conn->prepare('UPDATE calendar_events SET title = :title, description = :description, event_date = :event_date, event_type = :event_type WHERE calendar_event_id = :event_id AND user_id = :user_id');
        $statement->execute(['title' => $data['title'], 'description' => $data['description'] !== '' ? $data['description'] : null, 'event_date' => $data['event_date'], 'event_type' => $data['event_type'], 'event_id' => $eventId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }

    public function deleteReminderForUser(int $eventId, int $userId): bool
    {
        $statement = $this->conn->prepare('DELETE FROM calendar_events WHERE calendar_event_id = :event_id AND user_id = :user_id');
        $statement->execute(['event_id' => $eventId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }

    private function event(string $id, string $category, string $title, string $date, string $description, ?float $amount, ?string $urlPath, string $eventType): array
    {
        return ['id' => $id, 'category' => $category, 'title' => $title, 'date' => $date, 'description' => $description, 'amount' => $amount, 'url_path' => $urlPath, 'event_type' => $eventType];
    }

}
