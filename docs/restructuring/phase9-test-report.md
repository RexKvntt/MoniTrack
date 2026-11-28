# MoniTrack Phase 9 Test Report

Tested on 2026-11-27 using Laragon PHP 8.3.33, PDO_PGSQL, PostgreSQL 18.4, and Laragon Apache. Database checks used existing local data and wrapped temporary CRUD writes in transactions that were rolled back.

## Passed

- Project classes loaded without the old autoloader; all seven application Controllers extend `Database`.
- PHP parsing completed successfully for the application source files.
- PDO connected through the PostgreSQL driver; `SELECT 1` and a server-version query succeeded.
- Dashboard, transaction list/filter, budget, savings/contribution, calendar, and recurring-schedule queries returned expected data shapes.
- Transaction, budget, savings goal/contribution, reminder, and recurring expense create/read/update/delete flows ran inside rollback-only transactions.
- Ownership checks rejected access or updates for a different user ID in the tested transaction, budget, and reminder operations.
- Savings contributions received the current Manila date automatically.
- Login rejected an unknown account, registration rejected invalid fields, stored account password values were hashes, and unauthenticated session state was rejected.
- Initial HTTP check sent the root to login. After the landing-page fix, a live recheck returned HTTP 200 at `views/landing.php`; login and registration returned HTTP 200, and protected dashboard/transactions/calendar-event pages redirected unauthenticated visitors to login.
- CSS and JavaScript assets returned HTTP 200. Configuration, controller, model, and SQL paths returned HTTP 403.
- Nested view templates returned HTTP 403 after an Apache access-rule fix; direct view entry pages continued to work.

## Not covered

- A successful login and account registration were not performed because they require a known user password or create a persistent account. Invalid login and registration validation paths were tested instead.
- No destructive changes were made to existing records. CRUD checks were rolled back; browser-based interaction with an authenticated account was not performed.

## Finding fixed during testing

Direct HTTP requests to nested templates such as `views/transactions/index.php` initially returned HTTP 200 because the root allowlist also matched nested `index.php` files. A rewrite denial was added to `views/.htaccess`; repeated HTTP checks confirmed nested templates now return HTTP 403 while direct entry pages remain available.

`SavingsController` also lacked imports for `DateTimeImmutable` and `DateTimeZone`. The contribution-date CRUD check exposed the runtime error; imports were added and the full database check passed afterward.

After Phase 9, a checklist review also rendered the authenticated calendar entry page through Laragon PHP and confirmed its expected page title and calendar markup.
