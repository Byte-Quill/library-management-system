-- Fine payment state (DB-011). Existing databases: applied by
-- scripts/migrate-db.sh (version 007). Fresh installs get the columns
-- from 001_schema.sql. Historical fines are backfilled as 'assessed'.
ALTER TABLE loans ADD COLUMN fine_status ENUM('none', 'assessed', 'paid', 'waived') NOT NULL DEFAULT 'none' AFTER renewals_count;
ALTER TABLE loans ADD COLUMN fine_paid_at DATETIME NULL AFTER fine_status;
ALTER TABLE loans ADD COLUMN fine_waived_by BIGINT UNSIGNED NULL AFTER fine_paid_at;
ALTER TABLE loans ADD COLUMN fine_payment_method VARCHAR(40) NULL AFTER fine_waived_by;
ALTER TABLE loans ADD CONSTRAINT fk_loans_fine_waiver FOREIGN KEY (fine_waived_by) REFERENCES users(id) ON DELETE SET NULL;
UPDATE loans SET fine_status = 'assessed' WHERE fine_amount > 0 AND returned_at IS NOT NULL;
