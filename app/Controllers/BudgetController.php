<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Budget;

final class BudgetController
{
    public function index(): void
    {
        $this->requireAuthentication();
        $userId = Auth::user()['user_id'];
        View::render('budgets/index', [
            'budgets' => Budget::listForUser($userId),
            'message' => flash('success'),
            'today' => (new \DateTimeImmutable('today'))->format('Y-m-d'),
        ]);
    }

    public function create(): void
    {
        $this->requireAuthentication();
        $this->showForm(null, [], []);
    }

    public function store(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $data = $this->inputData();
        $errors = $this->validate($data, Auth::user()['user_id']);
        if ($errors !== []) {
            $this->showForm(null, $data, $errors);
            return;
        }

        Budget::create(Auth::user()['user_id'], $data);
        flash('success', 'Budget created.');
        redirect('/budgets');
    }

    public function edit(): void
    {
        $this->requireAuthentication();
        $budget = Budget::findForUser((int) ($_GET['id'] ?? 0), Auth::user()['user_id']);
        if ($budget === null) {
            $this->notFound();
        }
        $this->showForm($budget, $budget, []);
    }

    public function update(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $userId = Auth::user()['user_id'];
        $budgetId = filter_var($_POST['budget_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($budgetId === false || $budgetId === null) {
            $this->notFound();
        }
        $existing = Budget::findForUser((int) $budgetId, $userId);
        if ($existing === null) {
            $this->notFound();
        }

        $data = $this->inputData();
        $errors = $this->validate($data, $userId);
        if ($errors !== []) {
            $data['budget_id'] = (int) $budgetId;
            $this->showForm($existing, $data, $errors);
            return;
        }

        Budget::updateForUser((int) $budgetId, $userId, $data);
        flash('success', 'Budget updated.');
        redirect('/budgets');
    }

    public function delete(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $budgetId = filter_var($_POST['budget_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($budgetId === false || $budgetId === null || !Budget::deleteForUser((int) $budgetId, Auth::user()['user_id'])) {
            $this->notFound();
        }
        flash('success', 'Budget deleted.');
        redirect('/budgets');
    }

    private function inputData(): array
    {
        return [
            'category_id' => trim((string) ($_POST['category_id'] ?? '')),
            'amount' => trim((string) ($_POST['amount'] ?? '')),
            'start_date' => trim((string) ($_POST['start_date'] ?? '')),
            'end_date' => trim((string) ($_POST['end_date'] ?? '')),
        ];
    }

    private function validate(array $data, int $userId): array
    {
        $errors = [];
        if (!valid_money_amount($data['amount'])) {
            $errors['amount'] = 'Enter a budget amount greater than zero, with up to 2 decimal places.';
        }
        if (!ctype_digit($data['category_id']) || (int) $data['category_id'] < 1
            || !Budget::categoryIsExpenseOwnedByUser((int) $data['category_id'], $userId)) {
            $errors['category_id'] = 'Choose an Expense category that belongs to your account.';
        }
        if (!valid_date($data['start_date'])) {
            $errors['start_date'] = 'Enter a valid start date.';
        }
        if (!valid_date($data['end_date'])) {
            $errors['end_date'] = 'Enter a valid end date.';
        }
        if (valid_date($data['start_date']) && valid_date($data['end_date']) && $data['end_date'] < $data['start_date']) {
            $errors['end_date'] = 'The end date must be on or after the start date.';
        }
        return $errors;
    }

    private function showForm(?array $budget, array $values, array $errors): void
    {
        View::render('budgets/form', [
            'budget' => $budget,
            'values' => $values,
            'errors' => $errors,
            'categories' => Budget::expenseCategoriesForUser(Auth::user()['user_id']),
        ]);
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
