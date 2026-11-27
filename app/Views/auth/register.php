<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account | MoniTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(url('/assets/css/app.css')) ?>" rel="stylesheet"><link href="<?= e(url('/assets/css/design.css')) ?>" rel="stylesheet">
</head>
<body class="auth-page">
<main class="auth-shell">
    <section class="auth-brand"><span class="brand-mark">Moni<span>Track</span></span><p class="eyebrow">A FRESH START</p><h1>Know where every <span>peso</span> goes.</h1><p>Your account comes with a personal workspace and ready-to-use categories.</p></section>
    <section class="auth-card">
        <a class="wordmark" href="<?= e(url('/register')) ?>">Moni<span>Track</span></a>
        <h2>Create your account</h2><p class="muted">It only takes a minute to get started.</p>
        <form method="post" action="<?= e(url('/register')) ?>" data-client-validation novalidate>
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="full_name">Full name</label><input class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" type="text" id="full_name" name="full_name" value="<?= old($old, 'full_name') ?>" maxlength="100" autocomplete="name" required><?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?></div>
            <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= old($old, 'email') ?>" maxlength="150" autocomplete="email" required><?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?></div>
            <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required><?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?><div class="form-text">Use at least 8 characters.</div></div>
            <div class="mb-4"><label class="form-label" for="password_confirmation">Confirm password</label><input class="form-control <?= isset($errors['password_confirmation']) ? 'is-invalid' : '' ?>" type="password" id="password_confirmation" name="password_confirmation" data-confirm-password="password" minlength="8" maxlength="72" autocomplete="new-password" required><?php if (isset($errors['password_confirmation'])): ?><div class="invalid-feedback"><?= e($errors['password_confirmation']) ?></div><?php endif; ?></div>
            <button class="btn btn-primary w-100" type="submit">Create account</button>
        </form>
        <p class="auth-switch">Already registered? <a href="<?= e(url('/login')) ?>">Log in</a></p>
    </section>
</main>
<script src="<?= e(url('/assets/js/app.js')) ?>" defer></script>
</body>
</html>
