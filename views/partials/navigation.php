<?php
$navUser = \App\Core\Auth::user();
$navInitial = $navUser !== null
    ? mb_strtoupper(mb_substr(trim((string) $navUser['full_name']), 0, 1, 'UTF-8'), 'UTF-8')
    : '';
$navInitial = $navInitial !== '' ? $navInitial : '?';
$navigationItems = [
    'dashboard' => ['label' => 'Dashboard', 'path' => '/views/dashboard.php'],
    'transactions' => ['label' => 'Transactions', 'path' => '/views/transactions.php'],
    'budgets' => ['label' => 'Budgets', 'path' => '/views/budgets.php'],
    'savings' => ['label' => 'Savings', 'path' => '/views/savings.php'],
    'calendar' => ['label' => 'Calendar', 'path' => '/views/calendar.php'],
];
?>
<header class="app-header">
    <div class="brand-lockup">
        <a class="wordmark" href="<?= e(url('/')) ?>">Moni<span>Track</span></a>
    </div>
    <nav class="account-actions app-nav" aria-label="Main navigation">
        <?php foreach ($navigationItems as $key => $item): ?>
            <a class="app-nav-link <?= $activePage === $key ? 'active' : '' ?>" href="<?= e(url($item['path'])) ?>" <?= $activePage === $key ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="nav-account">
        <?php if ($navUser !== null): ?><span class="nav-avatar" aria-hidden="true"><?= e($navInitial) ?></span><span class="nav-user-name"><?= e($navUser['full_name']) ?></span><?php endif; ?>
        <button class="theme-toggle theme-toggle-compact" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode"><span aria-hidden="true">☾</span></button>
        <form method="post" action="<?= e(url('/views/logout.php')) ?>" class="nav-logout-form">
            <?= csrf_field() ?>
            <button class="app-nav-link app-nav-logout" type="submit">Log out</button>
        </form>
    </div>
</header>
