<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Track income and expenses, plan budgets, monitor savings, and see what is coming up with MoniTrack.">
    <title>MoniTrack | Know where every peso goes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(url('/assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="landing-page">
<header class="landing-header">
    <a class="wordmark" href="<?= e(url('/')) ?>">Moni<span>Track</span></a>
    <nav class="landing-navigation" aria-label="Main navigation">
        <a href="#features">Features</a><a href="#how-it-works">How it works</a><a href="#preview">Preview</a><a href="#faq">FAQ</a>
    </nav>
    <div class="landing-actions"><button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode"><span aria-hidden="true">☾</span></button><a class="landing-login" href="<?= e(url('/views/login.php')) ?>">Log in</a><a class="btn btn-primary" href="<?= e(url('/views/register.php')) ?>">Get started</a></div>
</header>

<main>
    <section class="landing-hero">
        <div class="landing-hero-copy">
            <span class="hero-kicker">PERSONAL BUDGET MANAGEMENT SYSTEM</span>
            <h1>Take control of <span>every peso.</span></h1>
            <p>Record income and expenses, set budgets, and grow your savings in one clear, simple dashboard, so you always know where your money goes.</p>
            <div class="hero-actions"><a class="btn btn-primary" href="<?= e(url('/views/register.php')) ?>">Create free account <span aria-hidden="true">→</span></a><a class="btn btn-hero-secondary" href="#how-it-works">See how it works</a></div>
        </div>
        <div class="hero-art" aria-label="Illustration of a balance and savings goal">
            <div class="hero-orbit"></div>
            <div class="hero-balance-card"><span>Remaining balance</span><strong>₱18,450.00</strong><small>November 2026 · 62% of income</small><div class="hero-mini-track"><i></i></div><small>Food &amp; Groceries · 62%</small><div class="hero-mini-track"><i class="transport-progress"></i></div></div>
            <div class="hero-goal-card"><span class="hero-goal-ring">68%</span><span><strong>Emergency fund</strong><small>₱34,000 of ₱50,000</small></span></div>
        </div>
        <div class="landing-stats"><div><strong>4 tools</strong><span>Income, budgets, savings, history</span></div><div><strong>1 dashboard</strong><span>Everything at a glance</span></div><div><strong>Real-time</strong><span>Balance and budget status</span></div><div><strong>100%</strong><span>Your data, your control</span></div></div>
    </section>

    <section id="features" class="landing-section features-section">
        <p class="eyebrow">FEATURES</p><h2>Everything you need to<br>manage your money</h2>
        <div class="feature-grid">
            <article class="feature-card"><span class="feature-icon">↕</span><h3>Income &amp; expense tracking</h3><p>Log every peso in or out with a category, date and note, so nothing slips through.</p></article>
            <article class="feature-card"><span class="feature-icon">◷</span><h3>Budget allocation</h3><p>Set limits per category and period, and see exactly how much is left before you overspend.</p></article>
            <article class="feature-card"><span class="feature-icon">◎</span><h3>Savings monitoring</h3><p>Create goals, add contributions, and watch each one fill up toward its target date.</p></article>
            <article class="feature-card"><span class="feature-icon">☷</span><h3>Transaction history</h3><p>Search and filter by type, category, date and amount to find any entry in seconds.</p></article>
            <article class="feature-card"><span class="feature-icon">▦</span><h3>Calendar &amp; reminders</h3><p>Keep bills, paydays and recurring expenses in one monthly view, with reminders.</p></article>
            <article class="feature-card"><span class="feature-icon">↗</span><h3>Spending velocity</h3><p>See your daily pace and projected month-end balance, so you can adjust early.</p></article>
        </div>
    </section>

    <section id="how-it-works" class="how-section">
        <div class="landing-section how-inner"><p class="eyebrow">HOW IT WORKS</p><h2>Three steps to financial clarity</h2><div class="steps-grid"><article><strong>01</strong><h3>Record</h3><p>Add your income and expenses as they happen.</p></article><article><strong>02</strong><h3>Plan</h3><p>Allocate budgets and set savings goals.</p></article><article><strong>03</strong><h3>Stay on track</h3><p>Follow your dashboard and spending velocity.</p></article></div></div>
    </section>

    <section id="preview" class="landing-section velocity-preview">
        <div><p class="eyebrow">SPENDING VELOCITY</p><h2>Know where you’ll land<br>before the month ends</h2><p>MoniTrack turns your recorded transactions into a daily spending pace and a projected month-end balance, so you can slow down early instead of finding out too late.</p><a class="btn btn-forest" href="<?= e(url('/views/register.php')) ?>">Start tracking <span aria-hidden="true">→</span></a></div>
        <article class="velocity-preview-card"><div class="preview-card-heading"><strong>Spending Velocity</strong><span class="preview-status">On track</span></div><small>Estimated daily spending</small><strong class="preview-value">₱521.15</strong><div class="preview-metrics"><div><small>Recommended daily</small><strong>₱615.00</strong></div><div><small>Remaining balance</small><strong>₱18,450.00</strong></div><div><small>Projected month-end</small><strong>₱9,200.00</strong></div></div><div class="preview-track"><i></i></div></article>
    </section>

    <section id="faq" class="landing-section faq-section"><p class="eyebrow">FAQ</p><h2>Common questions</h2><div class="faq-list"><details><summary>Is MoniTrack free to use?</summary><p>Yes. You can create an account and use MoniTrack to manage your personal finances.</p></details><details><summary>Is my balance the same as my bank balance?</summary><p>No. It is calculated from the income and expenses you record in MoniTrack.</p></details><details><summary>Can I track more than one savings goal?</summary><p>Yes. Create and track multiple goals, each with its own contributions and target.</p></details></div></section>

    <section class="landing-cta"><div><h2>Ready to <span>see where your money goes?</span></h2><p>Create your free account and record your first transaction in minutes.</p><a class="btn btn-primary" href="<?= e(url('/views/register.php')) ?>">Get started free <span aria-hidden="true">→</span></a></div></section>
</main>
<footer class="landing-footer"><a class="wordmark" href="<?= e(url('/')) ?>">Moni<span>Track</span></a><span>© <?= date('Y') ?> MoniTrack · Personal Budget Management System · A school project</span></footer>
<script src="<?= e(url('/assets/js/script.js')) ?>" defer></script>
</body>
</html>
