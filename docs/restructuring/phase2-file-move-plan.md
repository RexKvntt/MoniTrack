# MoniTrack Restructuring - Phase 2 File and Dependency Plan

This plan records the intended file mapping before restructuring. It is based on the current workspace; the separate `monitrack v2.zip` referenced in the brief was not supplied.

## Verified backups

- Complete project snapshot: `C:\Users\drarr\AppData\Local\Temp\MoniTrack-restructure-phase2\monitrack-project-phase2-20261127-170829.zip`
  - 315 archive entries.
  - Verified to contain `.git/` and `config/database.local.php`.
- PostgreSQL custom-format dump: `C:\Users\drarr\AppData\Local\Temp\MoniTrack-restructure-phase2\monitrack-postgresql-phase2-20261127-170923.dump`
  - `pg_restore --list` succeeded; 89 archive entries including 16 table entries.

The project snapshot is a private local backup and contains the existing local configuration. Do not publish or distribute it. The database dump contains database data and should also remain private.

## Planned file movements and conversions

| Current path | Planned target | Work |
|---|---|---|
| `app/Core/Database.php` | `config/Database.php` | Replace the static connection accessor with a PDO PostgreSQL `Database` class using private connection settings, protected `$conn`, constructor, and `connect()`. Read the current local config. |
| `config/database.local.php` | Keep | Preserve the current DSN and credentials; remain ignored by version control and protected from direct web access. |
| `config/database.example.php` | Keep | Retain as the safe setup example. |
| `app/Controllers/AuthController.php` | `controllers/authController.php` | Make it extend `Database`; move user and account/category SQL into instance methods. |
| `app/Controllers/HomeController.php` | `controllers/dashboardController.php` | Move dashboard SQL out of the current dashboard Model. |
| `app/Controllers/TransactionController.php` | `controllers/transactionController.php` | Move transaction and category queries from the current Model; retain owner-scoped operations. |
| `app/Controllers/BudgetController.php` | `controllers/budgetController.php` | Move budget and category queries from the current Model. |
| `app/Controllers/SavingsController.php` | `controllers/savingsController.php` | Move goal, contribution, and history queries from the current Model. |
| `app/Controllers/CalendarController.php` | `controllers/calendarController.php` | Move reminder and financial-event queries from the current Model. |
| SQL methods in `app/Models/RecurringExpense.php` | New `controllers/recurringExpenseController.php` | Move schedule lookup, create/update, and delete SQL into an inherited Controller. |
| `app/Models/User.php` | `models/authModel.php` | Convert to an instance Model that creates an `AuthController`; coordinate sign-in, registration, and form feedback. |
| `app/Models/Dashboard.php` | `models/dashboardModel.php` | Instantiate `DashboardController`; retain spending-velocity calculations and prepare data for the dashboard view. |
| `app/Models/Transaction.php` | `models/transactionModel.php` | Instantiate `TransactionController`; coordinate transaction forms, filters, validation, and recurring-schedule operations. |
| `app/Models/Budget.php` | `models/budgetModel.php` | Instantiate `BudgetController`; coordinate budget forms, validation, and results. |
| `app/Models/SavingsGoal.php` | `models/savingsModel.php` | Instantiate `SavingsController`; coordinate goals, contributions, validation, and history. |
| Calculation methods in `app/Models/RecurringExpense.php` | `models/recurringExpenseModel.php` | Preserve interval labels, occurrence dates, projections, and date helpers as instance Model behavior. |
| `app/Models/CalendarEvent.php` | `models/calendarModel.php` | Instantiate `CalendarController`; coordinate event-range results and reminder forms/actions. |
| `app/Views/partials/navigation.php` | `views/partials/navigation.php` | Update entry links and active-page handling for direct view URLs. |
| `app/Views/landing/index.php` | `views/index.php` | Make the landing page the public root view, preserving account links. |
| `app/Views/auth/login.php` | `views/login.php` | Instantiate `AuthModel`; retain login validation, CSRF, and form feedback. |
| `app/Views/auth/register.php` | `views/register.php` | Instantiate `AuthModel`; retain registration and default-category creation. |
| No current logout view | New `views/logout.php` | Add the direct-view endpoint that delegates logout to `AuthModel` and preserves CSRF/session handling. |
| `app/Views/home/index.php` | `views/dashboard.php` | Instantiate `DashboardModel`; preserve totals, budget/savings progress, spending velocity, and recent transactions. |
| `app/Views/transactions/index.php` | `views/transactions.php` | Instantiate `TransactionModel`; preserve search, date/type/category filters, sorting, recurring details, and CRUD links. |
| `app/Views/transactions/form.php` | `views/edit_transaction.php` | Reuse for create/edit as appropriate; retain recurring schedule controls and prefilled values. |
| No current delete view | New `views/delete_transaction.php` | Provide a POST-only delete endpoint delegated to `TransactionModel`, with CSRF and confirmation. |
| `app/Views/budgets/index.php` | `views/budgets.php` | Instantiate `BudgetModel`; preserve budget status and actual spending calculations. |
| `app/Views/budgets/form.php` | `views/edit_budget.php` | Reuse for create/edit, retaining validation and prefilled values. |
| No current delete view | New `views/delete_budget.php` | Provide a POST-only delete endpoint delegated to `BudgetModel`, with CSRF and confirmation. |
| `app/Views/savings/index.php` | `views/savings.php` | Instantiate `SavingsModel`; preserve goal progress and contribution history. |
| `app/Views/savings/form.php` | `views/edit_savings_goal.php` | Reuse for create/edit, retaining target-date behavior and validation. |
| `app/Views/savings/contribute.php` | `views/contribute_savings.php` | Delegate contribution validation and creation through `SavingsModel`. |
| No current savings delete view | New `views/delete_savings_goal.php` | Provide a POST-only delete endpoint delegated to `SavingsModel`, with CSRF and confirmation. |
| `app/Views/calendar/index.php` | `views/calendar.php` | Instantiate `CalendarModel`; preserve month navigation, filters, event details, and reminder actions. |
| Calendar event JSON handler in `app/Controllers/CalendarController.php` | `views/calendar_events.php` | Keep the authenticated date-range JSON endpoint and response contract used by `app.js`. |
| `app/Views/calendar/reminder_form.php` | `views/add_reminder.php` and `views/edit_reminder.php` | Split or share the template while preserving reminder fields, validation, and prefilled values. |
| No current reminder delete view | New `views/delete_reminder.php` | Provide a POST-only delete endpoint delegated to `CalendarModel`, with CSRF and confirmation. |
| `app/Views/errors/*.php` | `views/errors/*.php` | Retain not-found, server-error, and expired-session pages under a view subdirectory. |
| `public/assets/css/app.css` + `public/assets/css/design.css` | `assets/css/style.css` | Merge in current load order so the design overrides remain effective. |
| `public/assets/js/app.js` | `assets/js/script.js` | Move without losing form validation, delete confirmations, recurrence toggles, or calendar behavior. |
| `app/helpers.php` | Additional shared helper file, location to finalize before conversion | Preserve escaping, URL generation, CSRF, flash, validation, and date helpers; update every include path. |
| `app/Core/Auth.php` | Session/authentication behavior in `models/authModel.php` or a documented shared helper | Preserve session regeneration, cookie settings, sign-in/out, and user ownership access. Avoid leaving two active authentication implementations. |
| `routes/web.php`, `public/index.php`, `app/Core/View.php` | Retire after direct-view parity is verified | Replace the custom route table/front controller in the navigation phase; remove the old renderer only in legacy cleanup. |
| `database/monitrack.sql`, `database/migrations/*` | Keep unchanged | Preserve PostgreSQL schema, migration history, and all existing data. |
| `.git`, `.gitignore`, root `.htaccess`, root `index.php` | Keep and update only where necessary | Preserve Git history; protect internal directories; update the root redirect for the direct-view layout. |

## Dependency and reference updates

1. **Database inheritance:** every required Controller will include/require `config/Database.php`, extend `Database`, call `parent::__construct()`, call `connect()`, and use the inherited PDO `$conn` for prepared statements.
2. **Model construction:** each Model will `require_once` its corresponding Controller and hold a private Controller object initialized in its constructor. Cross-module work (transaction plus recurring schedule, dashboard aggregation, calendar event sources) must use the corresponding Models/Controllers without duplicating SQL or opening a competing static implementation.
3. **Direct-view flow:** each entry view will start the session through one shared bootstrap, include its Model, instantiate it, and delegate request processing. All form `action`, navigation `href`, redirects, query links, and script/style URLs must be updated to the new direct PHP view paths.
4. **Database and ownership:** all SQL remains PDO/PostgreSQL; every protected query keeps the authenticated user ID in its predicates. Transactions that save both a transaction and recurrence schedule retain their atomic transaction/rollback behavior.
5. **Security:** preserve CSRF checks on all state-changing POST requests, password hashing/verification, session ID regeneration, output escaping, POST-only deletion, and confirmation prompts. Add Apache deny rules for `config`, `controllers`, `models`, `database`, and other internals while allowing intended view endpoints and assets.
6. **Calendar client:** update the calendar events URL and base URL used by `app.js` and generated event links; preserve the existing JSON fields, Manila date handling, authentication, and reminder CSRF token.
7. **Assets/UI:** update all PHP view asset references to the consolidated `assets/css/style.css` and `assets/js/script.js`; preserve Bootstrap loading and current responsive design rules.
8. **Configuration and README:** document the new class flow, PDO PostgreSQL setup, direct-view URLs, and Laragon launch steps after implementation stabilizes.

## Execution order

The implementation should follow the brief’s phases: add and verify `Database.php`; convert Controllers; convert Models; convert Views; move assets and navigation; then remove legacy files only after feature/security parity is confirmed. No database schema migration is planned.
