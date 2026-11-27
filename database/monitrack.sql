-- MoniTrack PostgreSQL schema
--
-- Run once as a PostgreSQL administrator to create the application database:
--   CREATE DATABASE monitrack;
-- Then connect to monitrack and execute this file (for example, with psql -d monitrack -f database/monitrack.sql).
-- PostgreSQL does not support CREATE DATABASE inside a transaction, and pgAdmin query
-- tabs stay connected to the database they were opened against.

BEGIN;

CREATE TABLE users (
    user_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    category_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (user_id) ON DELETE CASCADE,
    category_name VARCHAR(100) NOT NULL,
    category_type VARCHAR(20) NOT NULL,
    CONSTRAINT categories_type_check CHECK (category_type IN ('Income', 'Expense')),
    CONSTRAINT categories_user_name_type_unique UNIQUE (user_id, category_name, category_type),
    CONSTRAINT categories_id_user_type_unique UNIQUE (category_id, user_id, category_type),
    CONSTRAINT categories_id_user_unique UNIQUE (category_id, user_id)
);

CREATE TABLE transactions (
    transaction_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (user_id) ON DELETE CASCADE,
    category_id BIGINT NOT NULL,
    transaction_type VARCHAR(20) NOT NULL,
    amount NUMERIC(12, 2) NOT NULL,
    transaction_date DATE NOT NULL,
    description TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT transactions_type_check CHECK (transaction_type IN ('Income', 'Expense')),
    CONSTRAINT transactions_amount_positive CHECK (amount > 0),
    CONSTRAINT transactions_category_owner_type_fk
        FOREIGN KEY (category_id, user_id, transaction_type)
        REFERENCES categories (category_id, user_id, category_type)
        ON DELETE RESTRICT
);

CREATE TABLE budgets (
    budget_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (user_id) ON DELETE CASCADE,
    category_id BIGINT NOT NULL,
    budget_amount NUMERIC(12, 2) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT budgets_amount_positive CHECK (budget_amount > 0),
    CONSTRAINT budgets_date_range_check CHECK (end_date >= start_date),
    CONSTRAINT budgets_category_owner_fk
        FOREIGN KEY (category_id, user_id)
        REFERENCES categories (category_id, user_id)
        ON DELETE RESTRICT
);

CREATE TABLE savings_goals (
    goal_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (user_id) ON DELETE CASCADE,
    goal_name VARCHAR(150) NOT NULL,
    target_amount NUMERIC(12, 2) NOT NULL,
    target_date DATE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT savings_goals_target_positive CHECK (target_amount > 0),
    CONSTRAINT savings_goals_id_user_unique UNIQUE (goal_id, user_id)
);

CREATE TABLE savings_contributions (
    contribution_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    goal_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL REFERENCES users (user_id) ON DELETE CASCADE,
    amount NUMERIC(12, 2) NOT NULL,
    contribution_date DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT savings_contributions_amount_positive CHECK (amount > 0),
    CONSTRAINT savings_contributions_goal_owner_fk
        FOREIGN KEY (goal_id, user_id)
        REFERENCES savings_goals (goal_id, user_id)
        ON DELETE CASCADE
);

-- A budget must use an Expense category. The trigger enforces this without
-- duplicating category_type in budgets, which is determined by category_id.
CREATE FUNCTION enforce_expense_budget_category() RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM categories
        WHERE category_id = NEW.category_id
          AND user_id = NEW.user_id
          AND category_type = 'Expense'
    ) THEN
        RAISE EXCEPTION 'Budget category must be an Expense category owned by the same user'
            USING ERRCODE = 'foreign_key_violation';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER budgets_expense_category_check
    BEFORE INSERT OR UPDATE OF category_id, user_id ON budgets
    FOR EACH ROW EXECUTE FUNCTION enforce_expense_budget_category();

-- Prevent changing a category type/name in a way that would invalidate budgets.
CREATE FUNCTION prevent_budget_category_reclassification() RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF (NEW.user_id, NEW.category_type) IS DISTINCT FROM (OLD.user_id, OLD.category_type)
       AND EXISTS (SELECT 1 FROM budgets WHERE category_id = OLD.category_id) THEN
        RAISE EXCEPTION 'A category used by a budget cannot change owner or type'
            USING ERRCODE = 'foreign_key_violation';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER categories_budget_integrity_check
    BEFORE UPDATE OF user_id, category_type ON categories
    FOR EACH ROW EXECUTE FUNCTION prevent_budget_category_reclassification();

CREATE INDEX categories_user_id_idx ON categories (user_id);
CREATE INDEX transactions_user_date_idx ON transactions (user_id, transaction_date DESC);
CREATE INDEX transactions_user_category_date_idx ON transactions (user_id, category_id, transaction_date DESC);
CREATE INDEX transactions_user_type_date_idx ON transactions (user_id, transaction_type, transaction_date DESC);
CREATE INDEX budgets_user_dates_idx ON budgets (user_id, start_date, end_date);
CREATE INDEX budgets_category_id_idx ON budgets (category_id);
CREATE INDEX savings_goals_user_id_idx ON savings_goals (user_id);
CREATE INDEX savings_contributions_user_date_idx ON savings_contributions (user_id, contribution_date DESC);
CREATE INDEX savings_contributions_goal_date_idx ON savings_contributions (goal_id, contribution_date DESC);

COMMIT;
