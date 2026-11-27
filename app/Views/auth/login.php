<?php
use App\Core\Auth;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | MoniTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(url('/assets/css/app.css')) ?>" rel="stylesheet"><link href="<?= e(url('/assets/css/design.css')) ?>" rel="stylesheet">
</head>
<body class="auth-page">
<main class="auth-shell">
    <section class="auth-brand"><span class="brand-mark">Moni<span>Track</span></span><p class="eyebrow">YOUR MONEY, IN VIEW</p><h1>Know where every <span>peso</span> goes.</h1><p>Track income and expenses, set budgets, and grow your savings in one place.</p></section>
    <section class="auth-card">
        <a class="wordmark" href="<?= e(url('/login')) ?>">Moni<span>Track</span></a>
        <h2>Welcome back</h2><p class="muted">Log in to your account.</p>
        <?php if (!empty($errors['form'])): ?><div class="alert alert-danger" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('/login')) ?>" data-client-validation novalidate>
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= old($old, 'email') ?>" autocomplete="email" required><?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?></div>
            <div class="mb-4"><label class="form-label" for="password">Password</label><input class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" type="password" id="password" name="password" autocomplete="current-password" required><?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?></div>
            <button class="btn btn-primary w-100" type="submit">Log in</button>
        </form>
        <p class="auth-switch">New here? <a href="<?= e(url('/register')) ?>">Create an account</a></p>
    </section>
</main>
<script src="<?= e(url('/assets/js/app.js')) ?>" defer></script>
</body>
</html>
