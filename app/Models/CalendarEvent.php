<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class CalendarEvent
{
    public static function eventsForRange(int $userId, string $rangeStart, string $rangeEnd): array
    {
        $events = [];
        $pdo = Database::connection();

        $transactions = $pdo->prepare(
            'SELECT t.transaction_id, t.transaction_type, t.amount, t.transaction_date,
                    t.description, c.category_name
             FROM transactions t
             JOIN categories c ON c.category_id = t.category_id AND c.user_id = t.user_id
             WHERE t.user_id = :user_id AND t.transaction_date >= :range_start AND t.transaction_date < :range_end
             ORDER BY t.transaction_date, t.transaction_id'
        );
        $transactions->execute(['user_id' => $userId, 'range_start' => $rangeStart, 'range_end' => $rangeEnd]);
        foreach ($transactions->fetchAll() as $transaction) {
            $description = trim((string) ($transaction['description'] ?? ''));
            $events[] = self::event(
                'transaction-' . $transaction['transaction_id'],
                'transactions',
                $transaction['transaction_type'] . ' · ' . ($description !== '' ? $description : $transaction['category_name']),
                $transaction['transaction_date'],
                'Category: ' . $transaction['category_name'],
                (float) $transaction['amount'],
                '/transactions/edit?id=' . (int) $transaction['transaction_id'],
                'Transaction'
            );
        }

        $goals = $pdo->prepare(
            'SELECT goal_id, goal_name, target_amount, target_date
             FROM savings_goals
             WHERE user_id = :user_id AND target_date >= :range_start AND target_date < :range_end
             ORDER BY target_date, goal_name'
        );
        $goals->execute(['user_id' => $userId, 'range_start' => $rangeStart, 'range_end' => $rangeEnd]);
        foreach ($goals->fetchAll() as $goal) {
            $events[] = self::event(
                'goal-' . $goal['goal_id'],
                'savings-goals',
                $goal['goal_name'] . ' · Target date',
                $goal['target_date'],
                'Savings goal target',
                (float) $goal['target_amount'],
                '/savings/edit?id=' . (int) $goal['goal_id'],
                'Savings Goal'
            );
        }

        $contributions = $pdo->prepare(
            'SELECT sc.contribution_id, sc.amount, sc.contribution_date, sg.goal_name
             FROM savings_contributions sc
             JOIN savings_goals sg ON sg.goal_id = sc.goal_id AND sg.user_id = sc.user_id
             WHERE sc.user_id = :user_id AND sc.contribution_date >= :range_start AND sc.contribution_date < :range_end
             ORDER BY sc.contribution_date, sc.contribution_id'
        );
        $contributions->execute(['user_id' => $userId, 'range_start' => $rangeStart, 'range_end' => $rangeEnd]);
        foreach ($contributions->fetchAll() as $contribution) {
            $events[] = self::event(
                'contribution-' . $contribution['contribution_id'],
                'savings-contributions',
                'Contribution · ' . $contribution['goal_name'],
                $contribution['contribution_date'],
                'Savings contribution to ' . $contribution['goal_name'],
                (float) $contribution['amount'],
                '/savings',
                'Savings Contribution'
            );
        }

        $budgets = $pdo->prepare(
            'SELECT b.budget_id, b.start_date, b.end_date, b.budget_amount, c.category_name
             FROM budgets b
             JOIN categories c ON c.category_id = b.category_id AND c.user_id = b.user_id
             WHERE b.user_id = :user_id
               AND ((b.start_date >= :start_range_start AND b.start_date < :start_range_end)
                    OR (b.end_date >= :end_range_start AND b.end_date < :end_range_end))
             ORDER BY b.start_date, b.budget_id'
        );
        $budgets->execute([
            'user_id' => $userId,
            'start_range_start' => $rangeStart,
            'start_range_end' => $rangeEnd,
            'end_range_start' => $rangeStart,
            'end_range_end' => $rangeEnd,
        ]);
        foreach ($budgets->fetchAll() as $budget) {
            if ($budget['start_date'] >= $rangeStart && $budget['start_date'] < $rangeEnd) {
                $events[] = self::event(
                    'budget-start-' . $budget['budget_id'],
                    'budgets',
                    'Budget begins · ' . $budget['category_name'],
                    $budget['start_date'],
                    'Budget period begins',
                    (float) $budget['budget_amount'],
                    '/budgets/edit?id=' . (int) $budget['budget_id'],
                    'Budget Start'
                );
            }
            if ($budget['end_date'] >= $rangeStart && $budget['end_date'] < $rangeEnd) {
                $events[] = self::event(
                    'budget-end-' . $budget['budget_id'],
                    'budgets',
                    'Budget ends · ' . $budget['category_name'],
                    $budget['end_date'],
                    'Budget period ends',
                    (float) $budget['budget_amount'],
                    '/budgets/edit?id=' . (int) $budget['budget_id'],
                    'Budget End'
                );
            }
        }

        $recurrences = $pdo->prepare(
            "SELECT re.source_transaction_id, re.frequency, re.interval_count, re.next_due_date,
                    re.end_date, re.is_active, t.amount, t.description, c.category_name
             FROM recurring_expenses re
             JOIN transactions t ON t.transaction_id = re.source_transaction_id
                                AND t.user_id = re.user_id AND t.transaction_type = 'Expense'
             JOIN categories c ON c.category_id = t.category_id AND c.user_id = t.user_id
             WHERE re.user_id = :user_id AND re.is_active = TRUE
               AND re.next_due_date < :range_end
               AND (re.end_date IS NULL OR re.end_date >= :range_start)
             ORDER BY re.next_due_date, re.source_transaction_id"
        );
        $recurrences->execute(['user_id' => $userId, 'range_start' => $rangeStart, 'range_end' => $rangeEnd]);
        foreach ($recurrences->fetchAll() as $schedule) {
            $description = trim((string) ($schedule['description'] ?? ''));
            $paymentName = $description !== '' ? $description : $schedule['category_name'];
            $dates = RecurringExpense::occurrenceDatesBetween(
                $schedule['frequency'],
                (int) $schedule['interval_count'],
                $schedule['next_due_date'],
                $schedule['end_date'],
                RecurringExpense::isActive($schedule['is_active']),
                $rangeStart,
                $rangeEnd
            );
            foreach ($dates as $index => $date) {
                $events[] = self::event(
                    'recurring-' . $schedule['source_transaction_id'] . '-' . $date,
                    'recurring-expenses',
                    'Expected payment · ' . $paymentName,
                    $date,
                    RecurringExpense::frequencyLabel($schedule['frequency'], (int) $schedule['interval_count'])
                        . ' · ' . $schedule['category_name'] . ' · Estimate',
                    (float) $schedule['amount'],
                    '/transactions/edit?id=' . (int) $schedule['source_transaction_id'],
                    'Expected Expense'
                );
            }
        }

        $reminders = $pdo->prepare(
            'SELECT calendar_event_id, title, description, event_date, event_type
             FROM calendar_events
             WHERE user_id = :user_id AND event_date >= :range_start AND event_date < :range_end
             ORDER BY event_date, calendar_event_id'
        );
        $reminders->execute(['user_id' => $userId, 'range_start' => $rangeStart, 'range_end' => $rangeEnd]);
        foreach ($reminders->fetchAll() as $reminder) {
            $event = self::event(
                'reminder-' . $reminder['calendar_event_id'],
                'personal-reminders',
                $reminder['title'],
                $reminder['event_date'],
                $reminder['description'] ?? '',
                null,
                null,
                $reminder['event_type']
            );
            $event['reminder_id'] = (int) $reminder['calendar_event_id'];
            $event['edit_path'] = '/calendar/reminders/edit?id=' . (int) $reminder['calendar_event_id'];
            $event['delete_path'] = '/calendar/reminders/delete';
            $events[] = $event;
        }

        usort($events, static fn (array $a, array $b): int => [$a['date'], $a['category'], $a['title']] <=> [$b['date'], $b['category'], $b['title']]);
        return $events;
    }

    public static function createForUser(int $userId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO calendar_events (user_id, title, description, event_date, event_type)
             VALUES (:user_id, :title, :description, :event_date, :event_type)
             RETURNING calendar_event_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'title' => $data['title'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'event_date' => $data['event_date'],
            'event_type' => $data['event_type'],
        ]);
        return (int) $statement->fetchColumn();
    }

    public static function findReminderForUser(int $eventId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT calendar_event_id, title, description, event_date, event_type
             FROM calendar_events WHERE calendar_event_id = :event_id AND user_id = :user_id'
        );
        $statement->execute(['event_id' => $eventId, 'user_id' => $userId]);
        $event = $statement->fetch();
        return $event ?: null;
    }

    public static function updateReminderForUser(int $eventId, int $userId, array $data): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE calendar_events
             SET title = :title, description = :description, event_date = :event_date, event_type = :event_type
             WHERE calendar_event_id = :event_id AND user_id = :user_id'
        );
        $statement->execute([
            'title' => $data['title'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'event_date' => $data['event_date'],
            'event_type' => $data['event_type'],
            'event_id' => $eventId,
            'user_id' => $userId,
        ]);
        return $statement->rowCount() > 0;
    }

    public static function deleteReminderForUser(int $eventId, int $userId): bool
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM calendar_events WHERE calendar_event_id = :event_id AND user_id = :user_id'
        );
        $statement->execute(['event_id' => $eventId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }

    private static function event(
        string $id,
        string $category,
        string $title,
        string $date,
        string $description,
        ?float $amount,
        ?string $urlPath,
        string $eventType
    ): array {
        return [
            'id' => $id,
            'category' => $category,
            'title' => $title,
            'date' => $date,
            'description' => $description,
            'amount' => $amount,
            'url_path' => $urlPath,
            'event_type' => $eventType,
        ];
    }
}
