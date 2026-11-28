<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/models/dashboardModel.php';
$user = \App\Core\Auth::user();
$model = new \App\Models\DashboardModel();
$dashboard = $model->dataForUser($user['user_id'], new \DateTimeImmutable('today', new \DateTimeZone('Asia/Manila')));
$message = flash('success');
$summary = $dashboard['summary'];
$velocity = $dashboard['spending_velocity'];
$formatAmount = static fn (string|int|float $amount): string => number_format((float) $amount, 2);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | MoniTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(url('/assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="app-page">
<?php $activePage = 'dashboard'; require __DIR__ . '/../partials/navigation.php'; ?>
<main class="container dashboard-shell">
    <?php if ($message): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <div class="dashboard-heading"><div><p class="eyebrow">PERSONAL FINANCE</p><h1 class="page-title">Good day, <?= e($user['full_name']) ?><span class="dashboard-status-line status-<?= e($velocity['status']) ?>"><?= e($velocity['status_label']) ?></span></h1><p class="muted">Here’s your financial overview for <?= e($dashboard['period_label']) ?>.</p></div><a class="btn btn-primary" href="<?= e(url('/views/edit_transaction.php')) ?>">＋ Add transaction</a></div>

    <section class="summary-grid" aria-label="Monthly financial summary">
        <article class="summary-card balance-summary"><div class="summary-label">Remaining balance <span class="summary-icon balance-icon">₱</span></div><p class="summary-amount <?= (float) $summary['remaining_balance'] < 0 ? 'negative' : 'positive' ?>">₱<?= $formatAmount($summary['remaining_balance']) ?></p><p class="summary-note">Income minus expenses</p></article>
        <article class="summary-card"><div class="summary-label">Income <span class="summary-icon income-icon">↗</span></div><p class="summary-amount positive">₱<?= $formatAmount($summary['total_income']) ?></p><p class="summary-note">This month</p></article>
        <article class="summary-card"><div class="summary-label">Expenses <span class="summary-icon expense-icon">↘</span></div><p class="summary-amount negative">₱<?= $formatAmount($summary['total_expenses']) ?></p><p class="summary-note">This month</p></article>
        <article class="summary-card"><div class="summary-label">Total savings <span class="summary-icon savings-icon">◎</span></div><p class="summary-amount">₱<?= $formatAmount($dashboard['total_savings']) ?></p><p class="summary-note">All recorded contributions</p></article>
    </section>

    <div class="dashboard-secondary-row"><span><strong><?= (int) $summary['transaction_count'] ?></strong> transactions this month</span><span>Monthly totals reset with the calendar month</span></div>

    <section class="dashboard-panel spending-velocity-panel velocity-<?= e($velocity['status']) ?>" aria-labelledby="spending-velocity-title" role="<?= in_array($velocity['status'], ['critical', 'warning'], true) ? 'alert' : 'status' ?>">
        <div class="panel-heading velocity-heading">
            <div><h2 id="spending-velocity-title">Spending Velocity</h2><p>Estimate based on income and expenses recorded for <?= e($dashboard['period_label']) ?>.</p></div>
            <span class="velocity-status"><?= e($velocity['status_label']) ?></span>
        </div>
        <p class="velocity-message"><?= e($velocity['message']) ?></p>
        <div class="velocity-metrics">
            <div><span>Average daily spending</span><strong>₱<?= $formatAmount($velocity['average_daily_spending']) ?></strong></div>
            <div><span>Recommended daily spending</span><strong><?= $velocity['recommended_daily_spending'] === null ? '—' : '₱' . $formatAmount($velocity['recommended_daily_spending']) ?></strong></div>
            <div><span>Current remaining balance</span><strong class="<?= $velocity['remaining_balance'] <= 0 ? 'negative' : 'positive' ?>">₱<?= $formatAmount($velocity['remaining_balance']) ?></strong></div>
            <div><span>Projected month-end balance</span><strong class="<?= $velocity['projected_month_end_balance'] !== null && $velocity['projected_month_end_balance'] < 0 ? 'negative' : 'positive' ?>"><?= $velocity['projected_month_end_balance'] === null ? '—' : '₱' . $formatAmount($velocity['projected_month_end_balance']) ?></strong></div>
            <div><span>Estimated funds exhaustion</span><strong><?= $velocity['remaining_balance'] <= 0 && $velocity['total_income'] > 0 ? 'Already exhausted' : ($velocity['estimated_exhaustion_date'] !== null ? e(date('M j, Y', strtotime($velocity['estimated_exhaustion_date']))) : ($velocity['status'] === 'on_track' ? 'Not projected this month' : '—')) ?></strong></div>
        </div>
        <?php if ($velocity['total_income'] > 0): ?>
            <div class="velocity-progress-label"><span>Recorded expenses vs. income</span><span><?= number_format($velocity['expense_progress_percent'], 0) ?>%</span></div>
            <div class="progress velocity-progress" role="progressbar" aria-label="Recorded expenses as a percentage of monthly income" aria-valuenow="<?= (int) round($velocity['expense_progress_percent']) ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: <?= number_format($velocity['expense_progress_percent'], 2, '.', '') ?>%"></div></div>
        <?php endif; ?>
        <?php if ($velocity['daily_spending_reduction'] !== null && $velocity['daily_spending_reduction'] > 0): ?><p class="velocity-reduction">To stay within recorded monthly income, reduce average spending by about ₱<?= $formatAmount($velocity['daily_spending_reduction']) ?> per day.</p><?php endif; ?>
        <p class="velocity-disclaimer">This is an estimate based only on transactions recorded this calendar month. It is not your actual bank balance, does not include money held before this month or income not yet recorded, and is not a guarantee of when funds will run out.</p>
    </section>

    <div class="dashboard-panels">
        <section class="dashboard-panel">
            <div class="panel-heading"><div><h2>Budget progress</h2><p>Your saved budgets with spending across each budget period.</p></div><span class="panel-count"><?= count($dashboard['budgets']) ?></span></div>
            <?php if ($dashboard['budgets'] === []): ?><div class="panel-empty"><span class="empty-icon">▤</span><strong>No budgets yet</strong><span>Your budgets will appear here after you create them.</span></div><?php else: ?>
                <div class="progress-list budget-progress-list" tabindex="0" aria-label="Budget progress list">
                <?php foreach ($dashboard['budgets'] as $budget): $amount=(float)$budget['budget_amount']; $spent=(float)$budget['spent']; $percent=$amount > 0 ? ($spent / $amount) * 100 : 0; $width=min(100,max(0,$percent)); ?>
                    <article class="progress-item"><div class="progress-title-row"><strong><?= e($budget['category_name']) ?></strong><span class="progress-percent <?= $percent > 100 ? 'over-limit' : '' ?>"><?= number_format($percent, 0) ?>%</span></div><div class="budget-progress-status"><span class="status-pill <?= strtolower($budget['budget_status']) ?>"><?= e($budget['budget_status']) ?></span></div><div class="progress-track"><span class="progress-fill <?= $percent > 100 ? 'over-limit' : '' ?>" style="width: <?= number_format($width, 2, '.', '') ?>%"></span></div><div class="progress-meta"><span>₱<?= $formatAmount($budget['spent']) ?> spent</span><span>of ₱<?= $formatAmount($budget['budget_amount']) ?></span></div><div class="progress-dates"><?= e(date('M j', strtotime($budget['start_date']))) ?> – <?= e(date('M j, Y', strtotime($budget['end_date']))) ?></div></article>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="dashboard-panel">
            <div class="panel-heading"><div><h2>Savings goals</h2><p>Progress from your recorded contributions.</p></div><span class="panel-count"><?= count($dashboard['goals']) ?></span></div>
            <?php if ($dashboard['goals'] === []): ?><div class="panel-empty"><span class="empty-icon">◎</span><strong>No savings goals yet</strong><span>Your savings goals will appear here when you add them.</span></div><?php else: ?>
                <div class="progress-list savings-progress-list" tabindex="0" aria-label="Savings goals progress list">
                <?php foreach ($dashboard['goals'] as $goal): $target=(float)$goal['target_amount']; $saved=(float)$goal['saved_amount']; $percent=$target > 0 ? ($saved / $target) * 100 : 0; $width=min(100,max(0,$percent)); ?>
                    <article class="progress-item"><div class="progress-title-row"><strong><?= e($goal['goal_name']) ?></strong><span class="progress-percent"><?= number_format($percent, 0) ?>%</span></div><div class="progress-track"><span class="progress-fill savings-fill" style="width: <?= number_format($width, 2, '.', '') ?>%"></span></div><div class="progress-meta"><span>₱<?= $formatAmount($goal['saved_amount']) ?> saved</span><span>of ₱<?= $formatAmount($goal['target_amount']) ?></span></div><div class="progress-dates"><?php if ($goal['target_date']): ?>Target date <?= e(date('M j, Y', strtotime($goal['target_date']))) ?><?php else: ?>₱<?= $formatAmount(max(0, $target - $saved)) ?> to go<?php endif; ?></div></article>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <section class="dashboard-panel recent-panel">
        <div class="panel-heading"><div><h2>Recent transactions</h2><p>Your five most recent income and expense entries.</p></div><a class="panel-link" href="<?= e(url('/views/transactions.php')) ?>">View all <span aria-hidden="true">→</span></a></div>
        <?php if ($dashboard['recent_transactions'] === []): ?><div class="panel-empty"><span class="empty-icon">↔</span><strong>No transactions yet</strong><span>Add an income or expense to start seeing your activity.</span><a class="btn btn-primary btn-sm mt-3" href="<?= e(url('/views/edit_transaction.php')) ?>">Add transaction</a></div><?php else: ?>
            <div class="table-responsive"><table class="table align-middle recent-table"><thead><tr><th>Description</th><th>Category</th><th>Date</th><th>Type</th><th class="text-end">Amount</th></tr></thead><tbody>
            <?php foreach ($dashboard['recent_transactions'] as $item): ?><tr><td class="recent-description"><?= e($item['description'] ?: '—') ?></td><td><?= e($item['category_name']) ?></td><td><?= e(date('M j, Y', strtotime($item['transaction_date']))) ?></td><td><span class="type-pill <?= $item['transaction_type'] === 'Income' ? 'income' : 'expense' ?>"><?= e($item['transaction_type']) ?></span></td><td class="text-end recent-amount <?= $item['transaction_type'] === 'Income' ? 'positive' : 'negative' ?>"><?= $item['transaction_type'] === 'Income' ? '+' : '−' ?>₱<?= $formatAmount($item['amount']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
</main>
<script src="<?= e(url('/assets/js/script.js')) ?>" defer></script>
</body>
</html>
