-- Track last password change so other sessions can be invalidated (SEC-020).
-- Existing databases: applied by scripts/migrate-db.sh (version 008).
-- Fresh installs get the column from 001_schema.sql.
ALTER TABLE users ADD COLUMN password_changed_at DATETIME NULL AFTER last_login_at;
