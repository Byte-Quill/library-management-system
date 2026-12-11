-- Record which staff account processed a return (DB-003).
-- Existing databases: applied by scripts/migrate-db.sh (version 006).
-- Fresh installs get the column from 001_schema.sql.
ALTER TABLE loans ADD COLUMN returned_by BIGINT UNSIGNED NULL AFTER issued_by;
ALTER TABLE loans ADD CONSTRAINT fk_loans_returner FOREIGN KEY (returned_by) REFERENCES users(id) ON DELETE SET NULL;
