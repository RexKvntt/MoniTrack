<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/models/transactionModel.php';
$model = new \App\Models\TransactionModel(); $pageData = $model->listing(\App\Core\Auth::user()['user_id']); $message = flash('success'); extract($pageData, EXTR_SKIP);
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Transactions | MoniTrack</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= e(url('/assets/css/style.css')) ?>" rel="stylesheet"></head>
<body class="app-page">
<?php $activePage = 'transactions'; require __DIR__ . '/../partials/navigation.php'; ?>
<main class="container transactions-shell">
    <div class="page-heading"><div><p class="eyebrow">YOUR FINANCES</p><h1 class="page-title">Transactions</h1><p class="muted">Add, review, and organize your income and expenses.</p></div><a class="btn btn-primary" href="<?= e(url('/views/edit_transaction.php')) ?>">＋ Add transaction</a></div>
    <?php if ($message): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <?php if ($errors !== []): ?><div class="alert alert-danger" role="alert"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form class="filter-panel" method="get" action="<?= e(url('/views/transactions.php')) ?>">
        <div class="filter-search"><label class="visually-hidden" for="search">Search descriptions</label><input class="form-control" id="search" name="search" type="search" value="<?= old($filters, 'search') ?>" placeholder="Search description"></div>
        <div><label class="visually-hidden" for="filter-type">Type</label><select class="form-select" id="filter-type" name="type"><option value="">All types</option><?php foreach (['Income', 'Expense'] as $type): ?><option value="<?= e($type) ?>" <?= $filters['type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select></div>
        <div><label class="visually-hidden" for="filter-category">Category</label><select class="form-select" id="filter-category" name="category_id"><option value="">All categories</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['category_id'] ?>" <?= $filters['category_id'] === (string) $category['category_id'] ? 'selected' : '' ?>><?= e($category['category_name']) ?></option><?php endforeach; ?></select></div>
        <div><label class="visually-hidden" for="date-from">From date</label><input class="form-control" id="date-from" type="date" name="date_from" value="<?= e($filters['date_from']) ?>" aria-label="From date"></div>
        <div><label class="visually-hidden" for="date-to">To date</label><input class="form-control" id="date-to" type="date" name="date_to" value="<?= e($filters['date_to']) ?>" aria-label="To date"></div>
        <div><label class="visually-hidden" for="sort">Sort by</label><select class="form-select" id="sort" name="sort"><option value="date" <?= $filters['sort'] === 'date' ? 'selected' : '' ?>>Date</option><option value="amount" <?= $filters['sort'] === 'amount' ? 'selected' : '' ?>>Amount</option></select></div>
        <div><label class="visually-hidden" for="direction">Sort direction</label><select class="form-select" id="direction" name="direction"><option value="desc" <?= $filters['direction'] === 'desc' ? 'selected' : '' ?>>Newest / highest</option><option value="asc" <?= $filters['direction'] === 'asc' ? 'selected' : '' ?>>Oldest / lowest</option></select></div>
        <div class="filter-actions"><button class="btn btn-primary" type="submit">Filter</button><a class="btn btn-outline-secondary" href="<?= e(url('/views/transactions.php')) ?>">Clear</a></div>
    </form>
    <div class="table-panel"><div class="table-responsive"><table class="table align-middle transaction-table"><thead><tr><th>Description</th><th>Category</th><th>Date</th><th>Type</th><th class="text-end">Amount</th><th class="text-end">Actions</th></tr></thead><tbody>
    <?php if ($transactions === []): ?><tr><td colspan="6" class="empty-state"><strong>No transactions found</strong><span>Try changing your filters or add your first transaction.</span></td></tr><?php endif; ?>
    <?php foreach ($transactions as $item): ?><tr>
        <td>
            <span class="transaction-description"><?= e($item['description'] ?: '—') ?></span>
            <?php if ($item['recurring_expense_id'] !== null): ?>
                <details class="recurring-details">
                    <summary><span class="recurring-badge <?= $item['recurring_is_active'] ? '' : 'paused' ?>"><?= $item['recurring_is_active'] ? 'Recurring' : 'Paused' ?> · <?= e($item['recurring_label']) ?></span></summary>
                    <div class="recurring-projection">
                        <?php if ($item['recurring_is_active']): ?>
                            <strong>Estimated future cost</strong>
                            <span>Per occurrence: ₱<?= e(number_format((float) $item['amount'], 2)) ?></span>
                            <span>Next 12 months (<?= (int) $item['recurring_projection']['twelve_month_count'] ?> payments): ₱<?= e(number_format($item['recurring_projection']['twelve_month_total'], 2)) ?></span>
                            <span>Next 5 years (<?= (int) $item['recurring_projection']['five_year_count'] ?> payments): ₱<?= e(number_format($item['recurring_projection']['five_year_total'], 2)) ?></span>
                            <small>Estimates assume the same amount and schedule continue.</small>
                        <?php else: ?>
                            <strong>This schedule is paused.</strong>
                            <span>Edit the transaction to resume or remove it.</span>
                        <?php endif; ?>
                        <span>Next expected: <?= e(date('M j, Y', strtotime($item['next_due_date']))) ?></span>
                        <span>Ends: <?= $item['recurring_end_date'] !== null ? e(date('M j, Y', strtotime($item['recurring_end_date']))) : 'No end date' ?></span>
                    </div>
                </details>
            <?php endif; ?>
        </td>
        <td><?= e($item['category_name']) ?></td>
        <td><?= e(date('M j, Y', strtotime($item['transaction_date']))) ?></td>
        <td><span class="type-pill <?= $item['transaction_type'] === 'Income' ? 'income' : 'expense' ?>"><?= e($item['transaction_type']) ?></span></td>
        <td class="amount-cell <?= $item['transaction_type'] === 'Income' ? 'positive' : 'negative' ?> text-end"><?= $item['transaction_type'] === 'Income' ? '+' : '−' ?>₱<?= e(number_format((float) $item['amount'], 2)) ?></td>
        <td><div class="row-actions"><a class="btn btn-light btn-sm" href="<?= e(url('/views/edit_transaction.php?id=' . (int) $item['transaction_id'])) ?>">Edit</a><form method="post" action="<?= e(url('/views/delete_transaction.php')) ?>" data-confirm-delete><input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="transaction_id" value="<?= (int) $item['transaction_id'] ?>"><button class="btn btn-light btn-sm delete-button" type="submit">Delete</button></form></div></td>
    </tr><?php endforeach; ?>
    </tbody></table></div></div>
</main>
<script src="<?= e(url('/assets/js/script.js')) ?>" defer></script>
</body></html>
