<?php

declare(strict_types=1);

namespace App\Models;

require_once dirname(__DIR__) . '/controllers/transactionController.php';

use App\Controllers\TransactionController;

final class TransactionModel
{
    private TransactionController $controller;

    public function __construct(?TransactionController $controller = null) { $this->controller = $controller ?? new TransactionController(); }

    public function listing(int $userId): array
    {
        $filters = $this->filters();
        $transactions = $this->controller->listTransactionsForUser($userId, $filters['filters']);
        foreach ($transactions as &$transaction) {
            if ($transaction['recurring_expense_id'] === null) continue;
            $transaction['recurring_is_active'] = RecurringExpense::isActive($transaction['recurring_is_active']);
            $transaction['recurring_label'] = RecurringExpense::frequencyLabel($transaction['frequency'], (int)$transaction['interval_count']);
            $transaction['recurring_projection'] = RecurringExpense::projectCosts((float)$transaction['amount'], $transaction['frequency'], (int)$transaction['interval_count'], $transaction['next_due_date'], $transaction['recurring_end_date'], $transaction['recurring_is_active']);
        }
        unset($transaction);
        return ['transactions'=>$transactions,'categories'=>$this->controller->categoriesForUser($userId),'filters'=>$filters['filters'],'errors'=>$filters['errors']];
    }

    private function filters(): array
    {
        $type = (string)($_GET['type'] ?? ''); $category = trim((string)($_GET['category_id'] ?? ''));
        $from = trim((string)($_GET['date_from'] ?? '')); $to = trim((string)($_GET['date_to'] ?? ''));
        $sort = (string)($_GET['sort'] ?? 'date'); $direction = strtolower((string)($_GET['direction'] ?? 'desc')); $errors = [];
        if (!in_array($type, ['', 'Income', 'Expense'], true)) { $errors[] = 'Choose a valid transaction type.'; $type = ''; }
        if ($category !== '' && (!ctype_digit($category) || (int)$category < 1)) { $errors[] = 'Choose a valid category.'; $category = ''; }
        if ($from !== '' && !valid_date($from)) { $errors[] = 'Enter a valid start date.'; $from = ''; }
        if ($to !== '' && !valid_date($to)) { $errors[] = 'Enter a valid end date.'; $to = ''; }
        if ($from !== '' && $to !== '' && $to < $from) { $errors[] = 'The end date must be on or after the start date.'; $from = $to = ''; }
        return ['filters'=>['search'=>mb_substr(trim((string)($_GET['search'] ?? '')),0,200),'type'=>$type,'category_id'=>$category,'date_from'=>$from,'date_to'=>$to,'sort'=>in_array($sort,['date','amount'],true)?$sort:'date','direction'=>in_array($direction,['asc','desc'],true)?$direction:'desc'],'errors'=>$errors];
    }

    public function form(int $userId, ?int $transactionId = null): ?array
    {
        $transaction = $transactionId === null ? null : $this->controller->findTransactionForUser($transactionId, $userId);
        if ($transactionId !== null && $transaction === null) return null;
        $recurringModel = new RecurringExpenseModel($this->controller->recurringExpenseController());
        $recurring = $transaction === null ? null : $recurringModel->forTransaction($transactionId, $userId);
        $values = $transaction === null ? [] : [
            'type'=>$transaction['transaction_type'],'category_id'=>(string)$transaction['category_id'],'amount'=>$transaction['amount'],
            'transaction_date'=>$transaction['transaction_date'],'description'=>$transaction['description'] ?? '',
            'has_recurring_schedule'=>$recurring !== null,'recurring_enabled'=>$recurring !== null?'1':'0',
            'recurring_active'=>$recurring !== null && RecurringExpense::isActive($recurring['is_active'])?'1':'0',
            'frequency'=>$recurring['frequency'] ?? 'Monthly','interval_count'=>$recurring !== null?(string)$recurring['interval_count']:'1',
            'next_due_date'=>$recurring['next_due_date'] ?? '', 'end_date'=>$recurring['end_date'] ?? '',
        ];
        return ['transaction'=>$transaction,'values'=>$values,'errors'=>[],'categories'=>$this->controller->categoriesForUser($userId),'recurrenceFrequencies'=>RecurringExpense::FREQUENCIES];
    }

    public function editForm(int $userId): ?array
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $id === false || $id === null ? null : $this->form($userId, (int)$id);
    }

    public function save(int $userId, bool $update = false): array
    {
        require_csrf();
        $data = ['type'=>(string)($_POST['type'] ?? ''),'category_id'=>trim((string)($_POST['category_id'] ?? '')),'amount'=>trim((string)($_POST['amount'] ?? '')),'transaction_date'=>trim((string)($_POST['transaction_date'] ?? '')),'description'=>trim((string)($_POST['description'] ?? '')),'recurring_enabled'=>($_POST['recurring_enabled'] ?? '')==='1','recurring_active'=>($_POST['recurring_active'] ?? '')==='1','frequency'=>(string)($_POST['frequency'] ?? ''),'interval_count'=>trim((string)($_POST['interval_count'] ?? '')),'next_due_date'=>trim((string)($_POST['next_due_date'] ?? '')),'end_date'=>trim((string)($_POST['end_date'] ?? ''))];
        $id = $update ? filter_var($_POST['transaction_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) : null;
        $existing = $update && $id ? $this->controller->findTransactionForUser((int)$id, $userId) : null;
        if ($update && ($id === false || $id === null || $existing === null)) return ['not_found'=>true];
        $recurringModel = new RecurringExpenseModel($this->controller->recurringExpenseController());
        $existingRecurring = $update ? $recurringModel->forTransaction((int)$id, $userId) : null;
        $data['has_recurring_schedule'] = $existingRecurring !== null;
        $errors = [];
        if (!in_array($data['type'], ['Income','Expense'], true)) $errors['type'] = 'Choose Income or Expense.';
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/',$data['amount']) || (float)$data['amount'] <= 0) $errors['amount'] = 'Enter an amount greater than zero, with up to 2 decimal places.';
        if (!valid_date($data['transaction_date'])) $errors['transaction_date'] = 'Enter a valid transaction date.';
        if (mb_strlen($data['description']) > 2000) $errors['description'] = 'Use a description of up to 2,000 characters.';
        if ($data['recurring_enabled']) {
            if ($data['type'] !== 'Expense') $errors['recurring_enabled'] = 'Only Expense transactions can have a recurring schedule.';
            if (!in_array($data['frequency'], RecurringExpense::FREQUENCIES, true)) $errors['frequency'] = 'Choose a valid recurrence frequency.';
            if (!ctype_digit($data['interval_count']) || (int)$data['interval_count'] < 1 || (int)$data['interval_count'] > 2147483647) $errors['interval_count'] = 'Enter a recurrence interval greater than zero.';
            if (!valid_date($data['next_due_date'])) $errors['next_due_date'] = 'Enter a valid next expected payment date.';
            if ($data['end_date'] !== '' && !valid_date($data['end_date'])) $errors['end_date'] = 'Enter a valid recurrence end date.';
            if (valid_date($data['next_due_date']) && valid_date($data['end_date']) && $data['end_date'] < $data['next_due_date']) $errors['end_date'] = 'The recurrence end date must be on or after the next payment date.';
        }
        if (!ctype_digit($data['category_id']) || (int)$data['category_id'] < 1) $errors['category_id'] = 'Choose a category.';
        elseif (in_array($data['type'],['Income','Expense'],true) && !$this->controller->categoryBelongsToUserAndType((int)$data['category_id'],$userId,$data['type'])) $errors['category_id'] = 'Choose a category that belongs to your account and matches the transaction type.';
        if ($errors !== []) { $data['transaction_id'] = $id; return ['invalid'=>true,'transaction'=>$existing,'values'=>$data,'errors'=>$errors,'categories'=>$this->controller->categoriesForUser($userId),'recurrenceFrequencies'=>RecurringExpense::FREQUENCIES]; }

        $this->controller->runAtomically(function () use ($update, $id, $userId, $data, $recurringModel): void {
            if ($update && !$data['recurring_enabled']) $recurringModel->remove((int)$id, $userId);
            if ($update) $this->controller->updateTransactionForUser((int)$id, $userId, $data);
            else $id = $this->controller->createTransaction($userId, $data);
            if ($data['recurring_enabled']) $recurringModel->save((int)$id, $userId, $data);
        });
        return ['success'=>$update?'Transaction updated.':'Transaction added.'];
    }

    public function delete(int $userId): bool
    {
        require_csrf();
        $id = filter_var($_POST['transaction_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $id !== false && $id !== null && $this->controller->deleteTransactionForUser((int)$id, $userId);
    }
}
