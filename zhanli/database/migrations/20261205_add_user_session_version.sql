-- Apply once after reviewing the existing users schema; preserves all user rows.
ALTER TABLE users ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1;
