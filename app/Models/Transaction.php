<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Transaction
{
    public static function categoriesForUser(int $userId, ?string $type = null): array
    {
        $sql = 'SELECT category_id, category_name, category_type FROM categories WHERE user_id = :user_id';
        $parameters = ['user_id' => $userId];
        if ($type !== null) {
            $sql .= ' AND category_type = :type';
            $parameters['type'] = $type;
        }
        $sql .= ' ORDER BY category_type, category_name';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public static function findForUser(int $transactionId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT t.transaction_id, t.category_id, t.transaction_type, t.amount, t.transaction_date, t.description, c.category_name
             FROM transactions t
             JOIN categories c ON c.category_id = t.category_id AND c.user_id = t.user_id
             WHERE t.transaction_id = :transaction_id AND t.user_id = :user_id'
        );
        $statement->execute(['transaction_id' => $transactionId, 'user_id' => $userId]);
        $transaction = $statement->fetch();
        return $transaction ?: null;
    }

    public static function listForUser(int $userId, array $filters): array
    {
        $conditions = ['t.user_id = :user_id'];
        $parameters = ['user_id' => $userId];

        if ($filters['search'] !== '') {
            $conditions[] = 't.description ILIKE :search';
            $parameters['search'] = '%' . $filters['search'] . '%';
        }
        if ($filters['type'] !== '') {
            $conditions[] = 't.transaction_type = :type';
            $parameters['type'] = $filters['type'];
        }
        if ($filters['category_id'] !== '') {
            $conditions[] = 't.category_id = :category_id';
            $parameters['category_id'] = (int) $filters['category_id'];
        }
        if ($filters['date_from'] !== '') {
            $conditions[] = 't.transaction_date >= :date_from';
            $parameters['date_from'] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $conditions[] = 't.transaction_date <= :date_to';
            $parameters['date_to'] = $filters['date_to'];
        }

        $sortColumn = $filters['sort'] === 'amount' ? 't.amount' : 't.transaction_date';
        $direction = $filters['direction'] === 'asc' ? 'ASC' : 'DESC';
        $sql = 'SELECT t.transaction_id, t.transaction_type, t.amount, t.transaction_date, t.description, t.category_id, c.category_name,
                       re.recurring_expense_id, re.frequency, re.interval_count, re.next_due_date,
                       re.end_date AS recurring_end_date, re.is_active AS recurring_is_active
                FROM transactions t
                JOIN categories c ON c.category_id = t.category_id AND c.user_id = t.user_id
                LEFT JOIN recurring_expenses re ON re.source_transaction_id = t.transaction_id AND re.user_id = t.user_id
                WHERE ' . implode(' AND ', $conditions) . " ORDER BY {$sortColumn} {$direction}, t.transaction_id DESC";

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public static function create(int $userId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO transactions (user_id, category_id, transaction_type, amount, transaction_date, description)
             VALUES (:user_id, :category_id, :type, :amount, :transaction_date, :description)
             RETURNING transaction_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'category_id' => $data['category_id'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
        ]);
        return (int) $statement->fetchColumn();
    }

    public static function updateForUser(int $transactionId, int $userId, array $data): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE transactions
             SET category_id = :category_id, transaction_type = :type, amount = :amount,
                 transaction_date = :transaction_date, description = :description
             WHERE transaction_id = :transaction_id AND user_id = :user_id'
        );
        $statement->execute([
            'category_id' => $data['category_id'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'transaction_id' => $transactionId,
            'user_id' => $userId,
        ]);
        return $statement->rowCount() > 0;
    }

    public static function deleteForUser(int $transactionId, int $userId): bool
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM transactions WHERE transaction_id = :transaction_id AND user_id = :user_id'
        );
        $statement->execute(['transaction_id' => $transactionId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }

    public static function categoryBelongsToUserAndType(int $categoryId, int $userId, string $type): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM categories WHERE category_id = :category_id AND user_id = :user_id AND category_type = :type'
        );
        $statement->execute(['category_id' => $categoryId, 'user_id' => $userId, 'type' => $type]);
        return $statement->fetchColumn() !== false;
    }
}
