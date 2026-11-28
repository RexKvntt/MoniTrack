# MoniTrack Restructuring File Comparison

The current application remains the source of its finance features, PostgreSQL schema, and interface. The instructor's reference was followed for the root-level `config`, `controllers`, `models`, `views`, `assets`, and `database` organization, Controller inheritance, Model-owned Controller objects, and direct PHP pages.

| Previous location or implementation | Current location or status | Result |
|---|---|---|
| `app/Core/Database.php` static connection accessor | `config/Database.php` | Replaced with a PDO PostgreSQL class using private configuration fields, protected `$conn`, a constructor, and `connect()`. |
| Namespaced Controller files under `app/Controllers/` | `controllers/*Controller.php` | Data operations were moved to root Controllers extending `Database`; route-rendering methods were retired. |
| `app/Models/User.php`, `Transaction.php`, `Budget.php`, `SavingsGoal.php`, and `CalendarEvent.php` | `models/*Model.php` | Reworked as Models that create and call their corresponding Controllers and coordinate validation and form actions. |
| Dashboard and recurring calculations formerly mixed with database operations | `models/dashboardModel.php`, `models/recurringExpenseModel.php`, `app/Models/Dashboard.php`, `app/Models/RecurringExpense.php` | Query work resides in Controllers; reusable calculations remain as small helpers. |
| `app/Views/` pages | `views/` direct entry pages and nested templates | Direct entry pages use Models and include templates. Nested template URLs are denied by Apache rules. |
| `routes/web.php`, `public/index.php`, `app/Core/View.php`, `app/Core/Database.php` | Removed | The direct-view flow no longer uses the custom route table, old public front controller, renderer, or static database accessor. |
| `public/assets/css/app.css` and `design.css` | `assets/css/style.css` | Combined in the prior stylesheet load order. |
| `public/assets/js/app.js` | `assets/js/script.js` | Consolidated JavaScript file retained for form validation, confirmations, recurring controls, and calendar behavior. |
| `app/Core/Auth.php`, `app/helpers.php` | Retained | Still used for session authentication and shared request/security helpers. |
| `database/monitrack.sql` and migration files | Retained | PostgreSQL schema and migration history remain in place. No schema import or destructive migration was performed in Phase 9. |

The project `.git` directory and the private local project/database backups were preserved. Database credentials stay in the ignored `config/database.local.php` file and are not part of this report.
