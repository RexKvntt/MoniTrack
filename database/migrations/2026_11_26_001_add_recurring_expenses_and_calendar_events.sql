-- MoniTrack feature migration: recurring expenses and personal calendar events.
-- Apply to an existing MoniTrack database after taking a backup.
-- The source_transaction_type discriminator lets a composite foreign key
-- guarantee that a recurring schedule points to an Expense owned by the same user.

BEGIN;

ALTER TABLE transactions
    ADD CONSTRAINT transactions_id_user_type_unique
    UNIQUE (transaction_id, user_id, transaction_type);

CREATE TABLE recurring_expenses (
    recurring_expense_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL,
    source_transaction_id BIGINT NOT NULL,
    source_transaction_type VARCHAR(20) NOT NULL DEFAULT 'Expense',
    frequency VARCHAR(20) NOT NULL,
    interval_count INTEGER NOT NULL DEFAULT 1,
    next_due_date DATE NOT NULL,
    end_date DATE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT recurring_expenses_source_type_check
        CHECK (source_transaction_type = 'Expense'),
    CONSTRAINT recurring_expenses_frequency_check
        CHECK (frequency IN ('Daily', 'Weekly', 'Monthly', 'Yearly')),
    CONSTRAINT recurring_expenses_interval_positive_check
        CHECK (interval_count > 0),
    CONSTRAINT recurring_expenses_end_date_check
        CHECK (end_date IS NULL OR end_date >= next_due_date),
    CONSTRAINT recurring_expenses_user_fk
        FOREIGN KEY (user_id)
        REFERENCES users (user_id)
        ON DELETE CASCADE,
    CONSTRAINT recurring_expenses_source_owner_type_fk
        FOREIGN KEY (source_transaction_id, user_id, source_transaction_type)
        REFERENCES transactions (transaction_id, user_id, transaction_type)
        ON DELETE CASCADE,
    CONSTRAINT recurring_expenses_source_transaction_unique
        UNIQUE (source_transaction_id)
);

CREATE INDEX recurring_expenses_user_due_idx
    ON recurring_expenses (user_id, next_due_date)
    WHERE is_active = TRUE;

CREATE TABLE calendar_events (
    calendar_event_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    event_type VARCHAR(30) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT calendar_events_title_nonempty_check
        CHECK (length(btrim(title)) > 0),
    CONSTRAINT calendar_events_type_check
        CHECK (event_type IN ('Reminder', 'Bill', 'Other')),
    CONSTRAINT calendar_events_user_fk
        FOREIGN KEY (user_id)
        REFERENCES users (user_id)
        ON DELETE CASCADE
);

CREATE INDEX calendar_events_user_date_idx
    ON calendar_events (user_id, event_date);

CREATE INDEX calendar_events_user_type_date_idx
    ON calendar_events (user_id, event_type, event_date);

COMMIT;
