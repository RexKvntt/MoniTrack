<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Models\RecurringExpense;
use App\Models\Transaction;

final class TransactionController
{
    public function index(): void
    {
        $this->requireAuthentication();
        $userId = Auth::user()['user_id'];
        $type = (string) ($_GET['type'] ?? '');
        $categoryId = trim((string) ($_GET['category_id'] ?? ''));
        $dateFrom = trim((string) ($_GET['date_from'] ?? ''));
        $dateTo = trim((string) ($_GET['date_to'] ?? ''));
        $sort = (string) ($_GET['sort'] ?? 'date');
        $direction = strtolower((string) ($_GET['direction'] ?? 'desc'));
        $errors = [];

        if (!in_array($type, ['', 'Income', 'Expense'], true)) {
            $errors[] = 'Choose a valid transaction type.';
            $type = '';
        }
        if ($categoryId !== '' && (!ctype_digit($categoryId) || (int) $categoryId < 1)) {
            $errors[] = 'Choose a valid category.';
            $categoryId = '';
        }
        if ($dateFrom !== '' && !valid_date($dateFrom)) {
            $errors[] = 'Enter a valid start date.';
            $dateFrom = '';
        }
        if ($dateTo !== '' && !valid_date($dateTo)) {
            $errors[] = 'Enter a valid end date.';
            $dateTo = '';
        }
        if ($dateFrom !== '' && $dateTo !== '' && $dateTo < $dateFrom) {
            $errors[] = 'The end date must be on or after the start date.';
            $dateFrom = $dateTo = '';
        }

        $filters = [
            'search' => mb_substr(trim((string) ($_GET['search'] ?? '')), 0, 200),
            'type' => $type,
            'category_id' => $categoryId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'sort' => in_array($sort, ['date', 'amount'], true) ? $sort : 'date',
            'direction' => in_array($direction, ['asc', 'desc'], true) ? $direction : 'desc',
        ];

        $transactions = Transaction::listForUser($userId, $filters);
        foreach ($transactions as &$transaction) {
            if ($transaction['recurring_expense_id'] === null) {
                continue;
            }
            $transaction['recurring_is_active'] = RecurringExpense::isActive($transaction['recurring_is_active']);
            $transaction['recurring_label'] = RecurringExpense::frequencyLabel(
                $transaction['frequency'],
                (int) $transaction['interval_count']
            );
            $transaction['recurring_projection'] = RecurringExpense::projectCosts(
                (float) $transaction['amount'],
                $transaction['frequency'],
                (int) $transaction['interval_count'],
                $transaction['next_due_date'],
                $transaction['recurring_end_date'],
                $transaction['recurring_is_active']
            );
        }
        unset($transaction);

        View::render('transactions/index', [
            'transactions' => $transactions,
            'categories' => Transaction::categoriesForUser($userId),
            'filters' => $filters,
            'errors' => $errors,
            'message' => flash('success'),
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
        $userId = Auth::user()['user_id'];
        $data = $this->inputData();
        $errors = $this->validate($data, $userId);
        if ($errors !== []) {
            $this->showForm(null, $data, $errors);
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $transactionId = Transaction::create($userId, $data);
            if ($data['recurring_enabled']) {
                RecurringExpense::saveForTransaction($transactionId, $userId, $data);
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        flash('success', 'Transaction added.');
        redirect('/transactions');
    }

    public function edit(): void
    {
        $this->requireAuthentication();
        $transaction = Transaction::findForUser((int) ($_GET['id'] ?? 0), Auth::user()['user_id']);
        if ($transaction === null) {
            $this->notFound();
        }
        $recurring = RecurringExpense::findForTransaction(
            (int) $transaction['transaction_id'],
            Auth::user()['user_id']
        );
        $values = [
            'type' => $transaction['transaction_type'],
            'category_id' => (string) $transaction['category_id'],
            'amount' => $transaction['amount'],
            'transaction_date' => $transaction['transaction_date'],
            'description' => $transaction['description'] ?? '',
            'has_recurring_schedule' => $recurring !== null,
            'recurring_enabled' => $recurring !== null ? '1' : '0',
            'recurring_active' => $recurring !== null && RecurringExpense::isActive($recurring['is_active']) ? '1' : '0',
            'frequency' => $recurring['frequency'] ?? 'Monthly',
            'interval_count' => $recurring !== null ? (string) $recurring['interval_count'] : '1',
            'next_due_date' => $recurring['next_due_date'] ?? '',
            'end_date' => $recurring['end_date'] ?? '',
        ];
        $this->showForm($transaction, $values, []);
    }

    public function update(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $userId = Auth::user()['user_id'];
        $transactionId = filter_var($_POST['transaction_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($transactionId === false || $transactionId === null) {
            $this->notFound();
        }
        $existing = Transaction::findForUser((int) $transactionId, $userId);
        if ($existing === null) {
            $this->notFound();
        }
        $existingRecurring = RecurringExpense::findForTransaction((int) $transactionId, $userId);

        $data = $this->inputData();
        $data['transaction_id'] = (int) $transactionId;
        $data['has_recurring_schedule'] = $existingRecurring !== null;
        $errors = $this->validate($data, $userId);
        if ($errors !== []) {
            $this->showForm($existing, $data, $errors);
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            if (!$data['recurring_enabled']) {
                RecurringExpense::deleteForTransaction((int) $transactionId, $userId);
            }
            Transaction::updateForUser((int) $transactionId, $userId, $data);
            if ($data['recurring_enabled']) {
                RecurringExpense::saveForTransaction((int) $transactionId, $userId, $data);
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        flash('success', 'Transaction updated.');
        redirect('/transactions');
    }

    public function delete(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $transactionId = filter_var($_POST['transaction_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($transactionId === false || $transactionId === null) {
            $this->notFound();
        }
        if (!Transaction::deleteForUser((int) $transactionId, Auth::user()['user_id'])) {
            $this->notFound();
        }

        flash('success', 'Transaction deleted.');
        redirect('/transactions');
    }

    private function inputData(): array
    {
        return [
            'type' => (string) ($_POST['type'] ?? ''),
            'category_id' => trim((string) ($_POST['category_id'] ?? '')),
            'amount' => trim((string) ($_POST['amount'] ?? '')),
            'transaction_date' => trim((string) ($_POST['transaction_date'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'recurring_enabled' => ($_POST['recurring_enabled'] ?? '') === '1',
            'recurring_active' => ($_POST['recurring_active'] ?? '') === '1',
            'frequency' => (string) ($_POST['frequency'] ?? ''),
            'interval_count' => trim((string) ($_POST['interval_count'] ?? '')),
            'next_due_date' => trim((string) ($_POST['next_due_date'] ?? '')),
            'end_date' => trim((string) ($_POST['end_date'] ?? '')),
        ];
    }

    private function validate(array &$data, int $userId): array
    {
        $errors = [];
        if (!in_array($data['type'], ['Income', 'Expense'], true)) {
            $errors['type'] = 'Choose Income or Expense.';
        }
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $data['amount']) || (float) $data['amount'] <= 0) {
            $errors['amount'] = 'Enter an amount greater than zero, with up to 2 decimal places.';
        }
        if (!valid_date($data['transaction_date'])) {
            $errors['transaction_date'] = 'Enter a valid transaction date.';
        }
        if (mb_strlen($data['description']) > 2000) {
            $errors['description'] = 'Use a description of up to 2,000 characters.';
        }
        if ($data['recurring_enabled']) {
            if ($data['type'] !== 'Expense') {
                $errors['recurring_enabled'] = 'Only Expense transactions can have a recurring schedule.';
            }
            if (!in_array($data['frequency'], RecurringExpense::FREQUENCIES, true)) {
                $errors['frequency'] = 'Choose a valid recurrence frequency.';
            }
            if (!ctype_digit($data['interval_count'])
                || (int) $data['interval_count'] < 1
                || (int) $data['interval_count'] > 2147483647) {
                $errors['interval_count'] = 'Enter a recurrence interval greater than zero.';
            }
            if (!valid_date($data['next_due_date'])) {
                $errors['next_due_date'] = 'Enter a valid next expected payment date.';
            }
            if ($data['end_date'] !== '' && !valid_date($data['end_date'])) {
                $errors['end_date'] = 'Enter a valid recurrence end date.';
            }
            if (valid_date($data['next_due_date']) && valid_date($data['end_date'])
                && $data['end_date'] < $data['next_due_date']) {
                $errors['end_date'] = 'The recurrence end date must be on or after the next payment date.';
            }
        }
        if (!ctype_digit($data['category_id']) || (int) $data['category_id'] < 1) {
            $errors['category_id'] = 'Choose a category.';
        } elseif (in_array($data['type'], ['Income', 'Expense'], true)
            && !Transaction::categoryBelongsToUserAndType((int) $data['category_id'], $userId, $data['type'])) {
            $errors['category_id'] = 'Choose a category that belongs to your account and matches the transaction type.';
        }
        return $errors;
    }

    private function showForm(?array $transaction, array $values, array $errors): void
    {
        $userId = Auth::user()['user_id'];
        View::render('transactions/form', [
            'transaction' => $transaction,
            'values' => $values,
            'errors' => $errors,
            'categories' => Transaction::categoriesForUser($userId),
            'recurrenceFrequencies' => RecurringExpense::FREQUENCIES,
        ]);
    }

    private function notFound(): never
    {
        http_response_code(404);
        View::render('errors/not_found');
        exit;
    }

    private function requireAuthentication(): void
    {
        if (!Auth::check()) {
            redirect('/login');
        }
    }
}
