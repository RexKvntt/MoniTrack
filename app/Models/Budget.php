<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Budget
{
    public static function listForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT b.budget_id, b.category_id, b.budget_amount, b.start_date, b.end_date,
                    c.category_name,
                    COALESCE(SUM(t.amount), 0) AS spent
             FROM budgets b
             JOIN categories c ON c.category_id = b.category_id
                              AND c.user_id = b.user_id
                              AND c.category_type = 'Expense'
             LEFT JOIN transactions t ON t.user_id = b.user_id
                                     AND t.category_id = b.category_id
                                     AND t.transaction_type = 'Expense'
                                     AND t.transaction_date BETWEEN b.start_date AND b.end_date
             WHERE b.user_id = :user_id
             GROUP BY b.budget_id, c.category_name
             ORDER BY b.start_date DESC, b.budget_id DESC"
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public static function findForUser(int $budgetId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT budget_id, category_id, budget_amount, start_date, end_date
             FROM budgets WHERE budget_id = :budget_id AND user_id = :user_id'
        );
        $statement->execute(['budget_id' => $budgetId, 'user_id' => $userId]);
        $budget = $statement->fetch();
        return $budget ?: null;
    }

    public static function expenseCategoriesForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT category_id, category_name FROM categories
             WHERE user_id = :user_id AND category_type = 'Expense'
             ORDER BY category_name"
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public static function categoryIsExpenseOwnedByUser(int $categoryId, int $userId): bool
    {
        $statement = Database::connection()->prepare(
            "SELECT 1 FROM categories
             WHERE category_id = :category_id AND user_id = :user_id AND category_type = 'Expense'"
        );
        $statement->execute(['category_id' => $categoryId, 'user_id' => $userId]);
        return $statement->fetchColumn() !== false;
    }

    public static function create(int $userId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO budgets (user_id, category_id, budget_amount, start_date, end_date)
             VALUES (:user_id, :category_id, :amount, :start_date, :end_date)
             RETURNING budget_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'category_id' => $data['category_id'],
            'amount' => $data['amount'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
        ]);
        return (int) $statement->fetchColumn();
    }

    public static function updateForUser(int $budgetId, int $userId, array $data): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE budgets SET category_id = :category_id, budget_amount = :amount,
                 start_date = :start_date, end_date = :end_date
             WHERE budget_id = :budget_id AND user_id = :user_id'
        );
        $statement->execute([
            'category_id' => $data['category_id'],
            'amount' => $data['amount'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'budget_id' => $budgetId,
            'user_id' => $userId,
        ]);
        return $statement->rowCount() > 0;
    }

    public static function deleteForUser(int $budgetId, int $userId): bool
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM budgets WHERE budget_id = :budget_id AND user_id = :user_id'
        );
        $statement->execute(['budget_id' => $budgetId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }
}
