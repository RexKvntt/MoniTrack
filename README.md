# MoniTrack

MoniTrack is a personal finance application for recording transactions, setting budgets, tracking savings goals, managing recurring expenses, and viewing financial calendar events and reminders.

## Technology

- PHP 8.1 or newer
- PostgreSQL 18
- PDO with the PDO_PGSQL driver
- Apache through Laragon
- Bootstrap and the project CSS/JavaScript assets

## Run through Laragon

1. Place the project at `C:\laragon\www\monitrack`.
2. Start Apache and PostgreSQL in Laragon.
3. Select a PHP version with `pdo_pgsql` enabled.
4. Configure the local database connection as described below.
5. Open [http://localhost/monitrack/](http://localhost/monitrack/) in a browser.

The root `index.php` forwards requests to the direct PHP entry pages under `views/`. The public entry page sends signed-in users to the dashboard and other visitors to login.

## Database configuration

`config/Database.php` reads `config/database.local.php` when it exists and otherwise reads `config/database.example.php`. Create or update the local file with a PostgreSQL DSN, username, and password. Keep the local file private; `.gitignore` excludes it and Apache denies direct access to the configuration directory. Do not put real credentials in the example file or commit them.

Example DSN format:

```text
pgsql:host=127.0.0.1;port=5432;dbname=monitrack
```

The `Database` class stores its connection settings privately, creates a PDO connection in `connect()`, and exposes the connection to its child Controllers through the protected `$conn` property. It enables PDO exceptions, associative fetch results, and native prepared statements. SQL and migrations are in `database/`; the restructuring did not replace PostgreSQL or import a new schema.

## Project structure

```text
assets/       Consolidated CSS and JavaScript
config/       Database class and example/local connection settings
controllers/  Database operations; Controllers extend Database
database/     PostgreSQL schema and migrations
docs/         Restructuring plans and verification reports
models/       Form handling, validation, and Controller coordination
storage/      Runtime storage directories
views/        Direct PHP entry pages and included page templates
index.php     Root redirect into the direct-view flow
```

`app/Core/Auth.php` holds the shared session authentication functions. `app/helpers.php` provides URL, escaping, CSRF, flash-message, and validation helpers. Small calculation helpers for dashboard spending velocity and recurring expense schedules remain under `app/Models/`.

## Request and CRUD flow

The entry pages in `views/` load `views/bootstrap.php`, which starts the session, sets the application base URL and timezone, and includes the Models. The entry page checks authentication where needed and includes its page template.

Each Model owns a Controller object. Models read request data, validate it, enforce CSRF on state-changing forms, and coordinate the requested operation. Controllers execute PostgreSQL queries with PDO prepared statements and apply the authenticated user's ID to protected record operations. Views render the returned data and provide forms, confirmations, and feedback. Deletions use POST requests.

For example, a transaction form submits to its direct entry page; `TransactionModel` validates the values and calls `TransactionController`; the Controller performs an ownership-scoped insert or update; the view then displays validation errors or redirects with a success message.

## Security notes

- Passwords are stored with PHP's password hashing functions and checked with `password_verify()`.
- The session ID is regenerated at sign-in; session cookies use HTTP-only and SameSite settings.
- State-changing forms use CSRF tokens.
- Protected queries include the user ID, and deletions use POST.
- Apache denies direct web access to configuration, controller, model, database, storage, and nested view-template files. Public page entry points and assets remain accessible.

## Documentation

- [File comparison report](docs/restructuring/file-comparison-report.md)
- [Phase 9 test report](docs/restructuring/phase9-test-report.md)
- [Phase 2 move plan and backup record](docs/restructuring/phase2-file-move-plan.md)
- [Database migrations guide](database/migrations/README.md)
