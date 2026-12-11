-- Loan renewal counter (FUN-002). For EXISTING databases created before
-- this column existed in 001_schema.sql. Run once only:
--   mysql <database> < database/004_loan_renewals.sql
-- Fresh installs get the column from 001_schema.sql, so do not run this
-- file on a fresh database (ADD COLUMN is not idempotent on MySQL).
ALTER TABLE loans ADD COLUMN renewals_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER fine_amount;
