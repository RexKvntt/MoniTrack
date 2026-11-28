<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/models/transactionModel.php';
$model = new \App\Models\TransactionModel(); $userId = \App\Core\Auth::user()['user_id']; $formMode = $formMode ?? 'create';
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { $pageData = $model->save($userId, $formMode === 'edit'); if (isset($pageData['success'])) { flash('success', $pageData['success']); redirect('/views/transactions.php'); } }
else { $pageData = $formMode === 'edit' ? $model->editForm($userId) : $model->form($userId); }
if ($pageData === null || !empty($pageData['not_found'])) { http_response_code(404); require dirname(__DIR__) . '/errors/not_found.php'; return; }
extract($pageData, EXTR_SKIP);
$editing = $transaction !== null;
$selectedType = (string) ($values['type'] ?? 'Expense');
$hasRecurringSchedule = !empty($values['has_recurring_schedule']);
$recurringEnabled = in_array($values['recurring_enabled'] ?? false, [true, '1', 1], true);
$recurringActive = array_key_exists('recurring_active', $values)
    ? in_array($values['recurring_active'], [true, '1', 1], true)
    : true;
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $editing ? 'Edit' : 'Add' ?> transaction | MoniTrack</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= e(url('/assets/css/style.css')) ?>" rel="stylesheet"></head>
<body class="app-page">
<?php $activePage = 'transactions'; require __DIR__ . '/../partials/navigation.php'; ?>
<main class="container form-shell">
    <a class="back-link" href="<?= e(url('/views/transactions.php')) ?>">← Transactions</a><p class="eyebrow">TRANSACTION MANAGEMENT</p><h1 class="page-title"><?= $editing ? 'Edit transaction' : 'Add a transaction' ?></h1><p class="muted">Record income or an expense in your personal workspace.</p>
    <?php if ($errors !== []): ?><div class="alert alert-danger" role="alert"><strong>Review the highlighted fields.</strong></div><?php endif; ?>
    <form class="form-panel" method="post" action="<?= e(url($editing ? '/views/edit_transaction.php' : '/views/edit_transaction.php')) ?>" data-client-validation novalidate>
        <?= csrf_field() ?>
        <?php if ($editing): ?><input type="hidden" name="transaction_id" value="<?= (int) $transaction['transaction_id'] ?>"><?php endif; ?>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="type">Transaction type <span class="required-mark">*</span></label><select class="form-select <?= isset($errors['type']) ? 'is-invalid' : '' ?>" id="type" name="type" required><option value="">Choose a type</option><option value="Income" <?= $selectedType === 'Income' ? 'selected' : '' ?>>Income</option><option value="Expense" <?= $selectedType === 'Expense' ? 'selected' : '' ?>>Expense</option></select><?php if(isset($errors['type'])): ?><div class="invalid-feedback"><?= e($errors['type']) ?></div><?php endif; ?></div>
            <div class="col-md-6"><label class="form-label" for="category_id">Category <span class="required-mark">*</span></label><select class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" id="category_id" name="category_id" required><option value="">Choose a category</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['category_id'] ?>" data-type="<?= e($category['category_type']) ?>" <?= (string) ($values['category_id'] ?? '') === (string) $category['category_id'] ? 'selected' : '' ?>><?= e($category['category_name']) ?></option><?php endforeach; ?></select><?php if(isset($errors['category_id'])): ?><div class="invalid-feedback"><?= e($errors['category_id']) ?></div><?php endif; ?></div>
            <div class="col-md-6"><label class="form-label" for="amount">Amount <span class="required-mark">*</span></label><div class="input-group"><span class="input-group-text">₱</span><input class="form-control <?= isset($errors['amount']) ? 'is-invalid' : '' ?>" type="number" id="amount" name="amount" data-positive-money value="<?= old($values, 'amount') ?>" min="0.01" max="9999999999.99" step="0.01" inputmode="decimal" required></div><?php if(isset($errors['amount'])): ?><div class="text-danger small mt-1"><?= e($errors['amount']) ?></div><?php endif; ?></div>
            <div class="col-md-6"><label class="form-label" for="transaction_date">Date <span class="required-mark">*</span></label><input class="form-control <?= isset($errors['transaction_date']) ? 'is-invalid' : '' ?>" type="date" id="transaction_date" name="transaction_date" value="<?= old($values, 'transaction_date') ?>" required><?php if(isset($errors['transaction_date'])): ?><div class="invalid-feedback"><?= e($errors['transaction_date']) ?></div><?php endif; ?></div>
            <div class="col-12"><label class="form-label" for="description">Description <span class="text-muted">(optional)</span></label><textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" id="description" name="description" rows="3" maxlength="2000"><?= old($values, 'description') ?></textarea><?php if(isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?></div>
            <div class="col-12 <?= $selectedType !== 'Expense' && !$hasRecurringSchedule && !$recurringEnabled ? 'd-none' : '' ?>" id="recurring-toggle-group" data-has-recurring-schedule="<?= $hasRecurringSchedule ? '1' : '0' ?>">
                <div class="recurring-toggle-card">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="recurring_enabled" name="recurring_enabled" value="1" <?= $recurringEnabled ? 'checked' : '' ?> data-has-schedule="<?= $hasRecurringSchedule ? '1' : '0' ?>">
                        <label class="form-check-label fw-semibold" for="recurring_enabled">Is this a recurring expense?</label>
                    </div>
                    <p class="form-text mb-0">Track an expected schedule without adding future payments to your actual transactions.</p>
                    <?php if ($hasRecurringSchedule): ?><p class="form-text mt-2 mb-0">Leave this on to edit or pause the schedule. Turn it off and save to remove the schedule.</p><?php endif; ?>
                    <?php if (isset($errors['recurring_enabled'])): ?><div class="text-danger small mt-2"><?= e($errors['recurring_enabled']) ?></div><?php endif; ?>
                    <?php if ($hasRecurringSchedule && $selectedType !== 'Expense'): ?><div class="alert alert-warning py-2 px-3 mt-3 mb-0 small">This schedule can only be linked to an Expense. Turn off the recurring option and save to remove it before changing the transaction type.</div><?php endif; ?>
                </div>
            </div>
            <div class="col-12" id="recurrence-settings" <?= $recurringEnabled ? '' : 'hidden' ?>>
                <div class="recurrence-settings-panel">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="recurring_active" name="recurring_active" value="1" <?= $recurringActive ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="recurring_active">Schedule is active</label>
                        <div class="form-text">Pause the schedule without removing its settings, or turn this off to deactivate it.</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="frequency">Recurrence frequency</label><select class="form-select <?= isset($errors['frequency']) ? 'is-invalid' : '' ?>" id="frequency" name="frequency" data-recurrence-required><?php foreach ($recurrenceFrequencies as $frequency): ?><option value="<?= e($frequency) ?>" <?= ($values['frequency'] ?? 'Monthly') === $frequency ? 'selected' : '' ?>><?= e($frequency) ?></option><?php endforeach; ?></select><?php if(isset($errors['frequency'])): ?><div class="invalid-feedback"><?= e($errors['frequency']) ?></div><?php endif; ?></div>
                        <div class="col-md-6"><label class="form-label" for="interval_count">Recurrence interval</label><input class="form-control <?= isset($errors['interval_count']) ? 'is-invalid' : '' ?>" type="number" id="interval_count" name="interval_count" min="1" max="2147483647" step="1" data-recurrence-required value="<?= old($values, 'interval_count') !== '' ? old($values, 'interval_count') : '1' ?>"><div class="form-text">For example, interval 2 with Weekly means every two weeks.</div><?php if(isset($errors['interval_count'])): ?><div class="invalid-feedback d-block"><?= e($errors['interval_count']) ?></div><?php endif; ?></div>
                        <div class="col-md-6"><label class="form-label" for="next_due_date">Next expected payment date</label><input class="form-control <?= isset($errors['next_due_date']) ? 'is-invalid' : '' ?>" type="date" id="next_due_date" name="next_due_date" data-range-start data-recurrence-required value="<?= old($values, 'next_due_date') ?>"><?php if(isset($errors['next_due_date'])): ?><div class="invalid-feedback"><?= e($errors['next_due_date']) ?></div><?php endif; ?></div>
                        <div class="col-md-6"><label class="form-label" for="recurring_end_date">End date <span class="text-muted">(optional)</span></label><input class="form-control <?= isset($errors['end_date']) ? 'is-invalid' : '' ?>" type="date" id="recurring_end_date" name="end_date" data-range-end value="<?= old($values, 'end_date') ?>"><?php if(isset($errors['end_date'])): ?><div class="invalid-feedback d-block"><?= e($errors['end_date']) ?></div><?php endif; ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="form-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/views/transactions.php')) ?>">Cancel</a><button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add transaction' ?></button></div>
    </form>
</main>
<script src="<?= e(url('/assets/js/script.js')) ?>" defer></script>
</body></html>
