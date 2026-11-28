<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/models/calendarModel.php';
$model = new \App\Models\CalendarModel(); extract($model->pageData(), EXTR_SKIP);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Financial Calendar | MoniTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(url('/assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="app-page">
<?php $activePage = 'calendar'; require __DIR__ . '/../partials/navigation.php'; ?>
<main class="container calendar-shell">
    <?php if ($message): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <div class="page-heading calendar-page-heading">
        <div><p class="eyebrow">SCHEDULE</p><h1 class="page-title">Calendar</h1><p class="muted">Transactions, savings dates, budget periods, and upcoming expenses in one place.</p></div>
        <a class="btn btn-primary" href="<?= e(url('/views/add_reminder.php')) ?>">＋ Add reminder</a>
    </div>

    <section id="financial-calendar" class="calendar-panel" data-events-url="<?= e(url('/views/calendar_events.php')) ?>" data-base-url="<?= e(url('/')) ?>" data-csrf-token="<?= e($csrfToken) ?>" data-initial-month="<?= e($initialMonth) ?>" data-today="<?= e($today) ?>">
        <div id="calendar-error" class="alert alert-danger" role="alert" hidden></div>
        <div class="calendar-toolbar">
            <div class="calendar-navigation" aria-label="Calendar month navigation">
                <button class="btn btn-light" type="button" id="calendar-previous" aria-label="Previous month">←</button>
                <button class="btn btn-outline-secondary" type="button" id="calendar-today">Today</button>
                <button class="btn btn-light" type="button" id="calendar-next" aria-label="Next month">→</button>
            </div>
            <h2 id="calendar-month-heading" aria-live="polite"></h2>
        </div>

        <div class="calendar-filters" aria-label="Calendar event filters">
            <strong>Show:</strong>
            <label><input type="checkbox" data-calendar-filter-all checked><span>All Events</span></label>
            <label><input type="checkbox" data-calendar-filter="transactions" checked><span class="calendar-key transactions-key"></span>Transactions</label>
            <label><input type="checkbox" data-calendar-filter="savings-goals" checked><span class="calendar-key goals-key"></span>Savings Goals</label>
            <label><input type="checkbox" data-calendar-filter="savings-contributions" checked><span class="calendar-key contributions-key"></span>Contributions</label>
            <label><input type="checkbox" data-calendar-filter="budgets" checked><span class="calendar-key budgets-key"></span>Budgets</label>
            <label><input type="checkbox" data-calendar-filter="recurring-expenses" checked><span class="calendar-key recurring-key"></span>Recurring Expenses</label>
            <label><input type="checkbox" data-calendar-filter="personal-reminders" checked><span class="calendar-key reminders-key"></span>Personal Reminders</label>
        </div>

        <div class="calendar-layout">
            <div class="calendar-main">
                <div class="calendar-weekdays" aria-hidden="true">
                    <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                </div>
                <div id="calendar-grid" class="calendar-grid" role="grid" aria-label="Monthly financial calendar">
                    <p class="calendar-loading">Loading calendar events…</p>
                </div>
            </div>

            <aside class="calendar-agenda" aria-label="Events on selected date">
                <section class="calendar-selected-events" aria-labelledby="selected-date-heading">
                    <div class="calendar-selected-heading"><div><p class="eyebrow">SELECTED DATE</p><h2 id="selected-date-heading">Choose a date</h2></div><span id="selected-event-count" class="panel-count">0</span></div>
                    <div id="selected-date-events" class="calendar-event-list"><p class="muted">Select a date to see its financial events.</p></div>
                </section>
            </aside>
        </div>
    </section>
</main>
<script src="<?= e(url('/assets/js/script.js')) ?>" defer></script>
</body>
</html>
