# Database migrations

Apply each migration once to an existing MoniTrack database, after taking a database backup. Run the command from the project root and enter the PostgreSQL password when prompted:

```powershell
C:\laragon\bin\postgresql\postgresql\bin\psql.exe -h 127.0.0.1 -p 5432 -U postgres -d monitrack -W -v ON_ERROR_STOP=1 -f database/migrations/2026_11_26_001_add_recurring_expenses_and_calendar_events.sql
```

The migration runs in a transaction. If a constraint or table creation fails, PostgreSQL rolls the migration back. Do not run this migration more than once on the same database.

The recurring-expense source reference includes the transaction owner and its `Expense` type, so the database rejects schedules linked to another user's transaction or an income transaction. Deleting the source transaction removes its schedule. Calendar events are owned by a user and are removed when that user is deleted.
