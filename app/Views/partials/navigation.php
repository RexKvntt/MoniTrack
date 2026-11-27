<?php
$navUser = \App\Core\Auth::user();
$navigationItems = [
    'dashboard' => ['label' => 'Dashboard', 'path' => '/'],
    'transactions' => ['label' => 'Transactions', 'path' => '/transactions'],
    'budgets' => ['label' => 'Budgets', 'path' => '/budgets'],
    'savings' => ['label' => 'Savings', 'path' => '/savings'],
    'calendar' => ['label' => 'Calendar', 'path' => '/calendar'],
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
        <?php if ($navUser !== null): ?><span class="nav-user-name"><?= e($navUser['full_name']) ?></span><?php endif; ?>
        <form method="post" action="<?= e(url('/logout')) ?>" class="nav-logout-form">
            <?= csrf_field() ?>
            <button class="app-nav-link app-nav-logout" type="submit">Log out</button>
        </form>
    </div>
</header>
