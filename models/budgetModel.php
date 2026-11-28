<?php

declare(strict_types=1);

namespace App\Models;

require_once dirname(__DIR__) . '/controllers/budgetController.php';

use App\Controllers\BudgetController;

final class BudgetModel
{
    private BudgetController $controller;

    public function __construct(?BudgetController $controller = null) { $this->controller = $controller ?? new BudgetController(); }

    public function listing(int $userId): array { return $this->controller->listBudgetsForUser($userId); }
    public function categories(int $userId): array { return $this->controller->expenseCategoriesForUser($userId); }

    public function form(int $userId, ?int $budgetId = null): ?array
    {
        $budget = $budgetId === null ? null : $this->controller->findBudgetForUser($budgetId, $userId);
        if ($budgetId !== null && $budget === null) return null;
        return ['budget' => $budget, 'values' => $budget ?? [], 'errors' => [], 'categories' => $this->categories($userId)];
    }

    public function editForm(int $userId): ?array
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $id === false || $id === null ? null : $this->form($userId, (int)$id);
    }

    public function save(int $userId, bool $update = false): array
    {
        require_csrf();
        $data = ['category_id'=>trim((string)($_POST['category_id'] ?? '')), 'amount'=>trim((string)($_POST['amount'] ?? '')), 'start_date'=>trim((string)($_POST['start_date'] ?? '')), 'end_date'=>trim((string)($_POST['end_date'] ?? ''))];
        $id = $update ? filter_var($_POST['budget_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) : null;
        $existing = $update && $id ? $this->controller->findBudgetForUser((int)$id, $userId) : null;
        if ($update && ($id === false || $id === null || $existing === null)) return ['not_found'=>true];
        $errors = [];
        if (!valid_money_amount($data['amount'])) $errors['amount'] = 'Enter a budget amount greater than zero, with up to 2 decimal places.';
        if (!ctype_digit($data['category_id']) || (int)$data['category_id'] < 1 || !$this->controller->categoryIsExpenseOwnedByUser((int)$data['category_id'], $userId)) $errors['category_id'] = 'Choose an Expense category that belongs to your account.';
        if (!valid_date($data['start_date'])) $errors['start_date'] = 'Enter a valid start date.';
        if (!valid_date($data['end_date'])) $errors['end_date'] = 'Enter a valid end date.';
        if (valid_date($data['start_date']) && valid_date($data['end_date']) && $data['end_date'] < $data['start_date']) $errors['end_date'] = 'The end date must be on or after the start date.';
        if ($errors !== []) return ['invalid'=>true,'budget'=>$existing,'values'=>$data,'errors'=>$errors,'categories'=>$this->categories($userId)];
        if ($update) $this->controller->updateBudgetForUser((int)$id, $userId, $data);
        else $this->controller->createBudget($userId, $data);
        return ['success'=>$update ? 'Budget updated.' : 'Budget created.'];
    }

    public function delete(int $userId): bool
    {
        require_csrf();
        $id = filter_var($_POST['budget_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $id !== false && $id !== null && $this->controller->deleteBudgetForUser((int)$id, $userId);
    }
}
