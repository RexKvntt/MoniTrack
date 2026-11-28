<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/models/authModel.php';
$model = new \App\Models\AuthModel();
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $pageData = $model->register();
    if (isset($pageData['success'])) { flash('success', $pageData['success']); redirect('/'); }
} else { $pageData = $model->registrationForm(); }
extract($pageData, EXTR_SKIP);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account | MoniTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(url('/assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="auth-page">
<button class="theme-toggle theme-toggle-floating" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode"><span aria-hidden="true">☾</span></button>
<main class="auth-shell">
    <section class="auth-brand"><span class="brand-mark">Moni<span>Track</span></span><h1>Know where every <span>peso</span> goes.</h1><p>Track income and expenses, set budgets, and grow your savings in one place.</p><div class="auth-visual-card" aria-hidden="true"><span>Emergency fund</span><strong>₱34,000</strong><div class="auth-visual-progress"><i></i></div></div></section>
    <section class="auth-card">
        <a class="wordmark" href="<?= e(url('/views/register.php')) ?>">Moni<span>Track</span></a>
        <h2>Create your account</h2><p class="muted">Start tracking in minutes.</p>
        <form method="post" action="<?= e(url('/views/register.php')) ?>" data-client-validation novalidate>
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="full_name">Full name</label><input class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" type="text" id="full_name" name="full_name" value="<?= old($old, 'full_name') ?>" placeholder="Maria Santos" maxlength="100" autocomplete="name" required><?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?></div>
            <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= old($old, 'email') ?>" placeholder="you@email.com" maxlength="150" autocomplete="email" required><?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?></div>
            <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" type="password" id="password" name="password" placeholder="At least 8 characters" minlength="8" maxlength="128" data-password-policy autocomplete="new-password" required><?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?><div class="form-text password-policy-hint">Use at least 8 characters, including a letter, a number, and a special character.</div></div>
            <div class="mb-4"><label class="form-label" for="password_confirmation">Confirm password</label><input class="form-control <?= isset($errors['password_confirmation']) ? 'is-invalid' : '' ?>" type="password" id="password_confirmation" name="password_confirmation" placeholder="Repeat password" data-confirm-password="password" minlength="8" maxlength="128" autocomplete="new-password" required><?php if (isset($errors['password_confirmation'])): ?><div class="invalid-feedback"><?= e($errors['password_confirmation']) ?></div><?php endif; ?></div>
            <button class="btn btn-primary w-100" type="submit">Create account</button>
        </form>
        <p class="auth-switch">Already registered? <a href="<?= e(url('/views/login.php')) ?>">Log in</a></p>
    </section>
</main>
<script src="<?= e(url('/assets/js/script.js')) ?>" defer></script>
</body>
</html>
