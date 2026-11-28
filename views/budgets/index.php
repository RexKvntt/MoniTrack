<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/models/budgetModel.php';
$model = new \App\Models\BudgetModel();
$budgets = $model->listing(\App\Core\Auth::user()['user_id']);
$message = flash('success');
$today = (new \DateTimeImmutable('today', new \DateTimeZone('Asia/Manila')))->format('Y-m-d');
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Budgets | MoniTrack</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= e(url('/assets/css/style.css')) ?>" rel="stylesheet"></head>
<body class="app-page">
<?php $activePage = 'budgets'; require __DIR__ . '/../partials/navigation.php'; ?>
<main class="container management-shell">
    <div class="page-heading"><div><p class="eyebrow">SPENDING PLAN</p><h1 class="page-title">Budgets</h1><p class="muted">Compare expenses with the amount you set for each category and date range.</p></div><a class="btn btn-primary" href="<?= e(url('/views/edit_budget.php')) ?>">＋ Add budget</a></div>
    <?php if ($message): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <?php if ($budgets === []): ?><section class="management-empty"><span class="empty-icon">▤</span><h2>No budgets yet</h2><p>Create a budget for an expense category to start tracking your spending.</p><a class="btn btn-primary" href="<?= e(url('/views/edit_budget.php')) ?>">Create a budget</a></section><?php else: ?>
    <section class="budget-grid" aria-label="Your budgets">
        <?php foreach ($budgets as $budget): $amount=(float)$budget['budget_amount'];$spent=(float)$budget['spent'];$remaining=$amount-$spent;$percent=$amount>0?($spent/$amount)*100:0;$width=min(100,max(0,$percent));$isOver=$spent>$amount;$state=$budget['start_date']>$today?'Upcoming':($budget['end_date']<$today?'Ended':'Active'); ?>
        <article class="management-card">
            <div class="management-card-top"><div><span class="status-pill <?= strtolower($state) ?>"><?= e($state) ?></span><h2><?= e($budget['category_name']) ?></h2></div><div class="inline-actions"><a class="btn btn-light btn-sm" href="<?= e(url('/views/edit_budget.php?id='.(int)$budget['budget_id'])) ?>">Edit</a><form method="post" action="<?= e(url('/views/delete_budget.php')) ?>" data-confirm-delete data-confirm-message="Delete this budget?"><?= csrf_field() ?><input type="hidden" name="budget_id" value="<?= (int)$budget['budget_id'] ?>"><button class="btn btn-light btn-sm delete-button" type="submit">Delete</button></form></div></div>
            <p class="budget-amount">₱<?= number_format($amount,2) ?><span> allocated</span></p>
            <div class="progress-title-row"><span>Period utilization</span><span class="progress-percent <?= $isOver?'over-limit':'' ?>"><?= number_format($percent,0) ?>%</span></div><div class="progress-track"><span class="progress-fill <?= $isOver?'over-limit':'' ?>" style="width: <?= number_format($width,2,'.','') ?>%"></span></div>
            <div class="budget-metrics"><div><span>Spent</span><strong>₱<?= number_format($spent,2) ?></strong></div><div><span><?= $isOver?'Over budget':'Remaining' ?></span><strong class="<?= $isOver?'negative':'positive' ?>">₱<?= number_format(abs($remaining),2) ?></strong></div></div>
            <?php if ($isOver): ?><div class="budget-warning" role="status">Spending is ₱<?= number_format($spent-$amount,2) ?> over this budget.</div><?php endif; ?>
            <p class="management-period"><?= e(date('M j, Y',strtotime($budget['start_date']))) ?> – <?= e(date('M j, Y',strtotime($budget['end_date']))) ?></p>
        </article>
        <?php endforeach; ?>
    </section><?php endif; ?>
</main>
<script src="<?= e(url('/assets/js/script.js')) ?>" defer></script>
</body></html>
