<?php

declare(strict_types=1);

namespace App\Controllers;

require_once dirname(__DIR__) . '/config/Database.php';


final class BudgetController extends \Database
{
    public function __construct()
    {
        parent::__construct();
        $this->connect();
    }

    public function listBudgetsForUser(int $userId): array
    {
        $statement = $this->conn->prepare(
            "SELECT b.budget_id, b.category_id, b.budget_amount, b.start_date, b.end_date,
                    c.category_name, COALESCE(SUM(t.amount), 0) AS spent
             FROM budgets b
             JOIN categories c ON c.category_id = b.category_id
                              AND c.user_id = b.user_id AND c.category_type = 'Expense'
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

    public function findBudgetForUser(int $budgetId, int $userId): ?array
    {
        $statement = $this->conn->prepare(
            'SELECT budget_id, category_id, budget_amount, start_date, end_date
             FROM budgets WHERE budget_id = :budget_id AND user_id = :user_id'
        );
        $statement->execute(['budget_id' => $budgetId, 'user_id' => $userId]);
        $budget = $statement->fetch();
        return $budget ?: null;
    }

    public function expenseCategoriesForUser(int $userId): array
    {
        $statement = $this->conn->prepare(
            "SELECT category_id, category_name FROM categories
             WHERE user_id = :user_id AND category_type = 'Expense' ORDER BY category_name"
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function categoryIsExpenseOwnedByUser(int $categoryId, int $userId): bool
    {
        $statement = $this->conn->prepare(
            "SELECT 1 FROM categories
             WHERE category_id = :category_id AND user_id = :user_id AND category_type = 'Expense'"
        );
        $statement->execute(['category_id' => $categoryId, 'user_id' => $userId]);
        return $statement->fetchColumn() !== false;
    }

    public function createBudget(int $userId, array $data): int
    {
        $statement = $this->conn->prepare(
            'INSERT INTO budgets (user_id, category_id, budget_amount, start_date, end_date)
             VALUES (:user_id, :category_id, :amount, :start_date, :end_date) RETURNING budget_id'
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

    public function updateBudgetForUser(int $budgetId, int $userId, array $data): bool
    {
        $statement = $this->conn->prepare(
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

    public function deleteBudgetForUser(int $budgetId, int $userId): bool
    {
        $statement = $this->conn->prepare(
            'DELETE FROM budgets WHERE budget_id = :budget_id AND user_id = :user_id'
        );
        $statement->execute(['budget_id' => $budgetId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }

}
