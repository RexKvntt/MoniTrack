<?php

declare(strict_types=1);

namespace App\Controllers;

require_once dirname(__DIR__) . '/config/Database.php';

use PDO;

final class RecurringExpenseController extends \Database
{
    public function __construct(?PDO $sharedConnection = null)
    {
        parent::__construct();
        $this->connect();
        if ($sharedConnection instanceof PDO) {
            $this->conn = $sharedConnection;
        }
    }

    public function findForTransaction(int $transactionId, int $userId): ?array
    {
        $statement = $this->conn->prepare(
            'SELECT recurring_expense_id, user_id, source_transaction_id, frequency,
                    interval_count, next_due_date, end_date, is_active
             FROM recurring_expenses
             WHERE source_transaction_id = :transaction_id AND user_id = :user_id'
        );
        $statement->execute(['transaction_id' => $transactionId, 'user_id' => $userId]);
        $schedule = $statement->fetch();
        return $schedule ?: null;
    }

    public function saveForTransaction(int $transactionId, int $userId, array $data): void
    {
        $existing = $this->findForTransaction($transactionId, $userId);
        if ($existing !== null) {
            $statement = $this->conn->prepare(
                'UPDATE recurring_expenses
                 SET frequency = :frequency, interval_count = :interval_count,
                     next_due_date = :next_due_date, end_date = :end_date, is_active = :is_active
                 WHERE recurring_expense_id = :recurring_expense_id
                   AND source_transaction_id = :transaction_id AND user_id = :user_id'
            );
            $statement->execute([
                'frequency' => $data['frequency'],
                'interval_count' => $data['interval_count'],
                'next_due_date' => $data['next_due_date'],
                'end_date' => $data['end_date'] !== '' ? $data['end_date'] : null,
                'is_active' => $data['recurring_active'] ? 'true' : 'false',
                'recurring_expense_id' => $existing['recurring_expense_id'],
                'transaction_id' => $transactionId,
                'user_id' => $userId,
            ]);
            return;
        }

        $statement = $this->conn->prepare(
            'INSERT INTO recurring_expenses
                (user_id, source_transaction_id, frequency, interval_count, next_due_date, end_date, is_active)
             VALUES (:user_id, :transaction_id, :frequency, :interval_count, :next_due_date, :end_date, :is_active)'
        );
        $statement->execute([
            'user_id' => $userId,
            'transaction_id' => $transactionId,
            'frequency' => $data['frequency'],
            'interval_count' => $data['interval_count'],
            'next_due_date' => $data['next_due_date'],
            'end_date' => $data['end_date'] !== '' ? $data['end_date'] : null,
            'is_active' => $data['recurring_active'] ? 'true' : 'false',
        ]);
    }

    public function deleteForTransaction(int $transactionId, int $userId): bool
    {
        $statement = $this->conn->prepare(
            'DELETE FROM recurring_expenses
             WHERE source_transaction_id = :transaction_id AND user_id = :user_id'
        );
        $statement->execute(['transaction_id' => $transactionId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }

    public function activeSchedulesForRange(int $userId, string $rangeStart, string $rangeEnd): array
    {
        $statement = $this->conn->prepare(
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
        $statement->execute([
            'user_id' => $userId,
            'range_start' => $rangeStart,
            'range_end' => $rangeEnd,
        ]);
        return $statement->fetchAll();
    }
}
