#!/usr/bin/env bash
# Apply numbered schema migrations (database/004_*.sql onwards) to an
# EXISTING database, recording each applied version in schema_migrations.
# Fresh installs should use scripts/setup-db.sh first (it installs the
# 001-003 baseline); running this script afterwards is safe and applies
# any not-yet-applied migrations exactly once.
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
  echo ".env not found. Copy .env.example to .env and fill in your database values first."
  exit 1
fi

if ! command -v mysql >/dev/null 2>&1; then
  echo "mysql client not found. Install MySQL/MariaDB client tools first."
  exit 1
fi

set -a
source .env
set +a

HOST="${DB_HOST:-127.0.0.1}"
PORT="${DB_PORT:-3306}"
DATABASE="${DB_NAME:-digital_library}"
USER="${DB_USER:-root}"
PASSWORD="${DB_PASS:-}"

if [ -n "${DB_URL:-}" ]; then
  eval "$(python3 - "$DB_URL" <<'PY'
import shlex
import sys
from urllib.parse import urlparse
u = urlparse(sys.argv[1])
print(f"HOST={shlex.quote(u.hostname or '127.0.0.1')}")
print(f"PORT={shlex.quote(str(u.port or 3306))}")
print(f"DATABASE={shlex.quote(u.path.lstrip('/'))}")
print(f"USER={shlex.quote(u.username or '')}")
print(f"PASSWORD={shlex.quote(u.password or '')}")
PY
)"
fi

if [ -z "$DATABASE" ]; then
  echo "Could not determine database name. Set DB_NAME or DB_URL in .env."
  exit 1
fi
if ! [[ "$DATABASE" =~ ^[A-Za-z0-9_]+$ ]]; then
  echo "Database name contains invalid characters: $DATABASE"
  exit 1
fi

run_mysql() {
  if [ -n "$PASSWORD" ]; then
    mysql -h "$HOST" -P "$PORT" -u "$USER" -p"$PASSWORD" "$@"
  else
    mysql -h "$HOST" -P "$PORT" -u "$USER" "$@"
  fi
}

run_mysql "$DATABASE" -e "CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(20) PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 001-003 are the setup-db.sh baseline (idempotent, safe to re-import).
# Import 003 explicitly: existing databases created before SEC-002 may
# not have password_resets yet, and seeding 003 as applied without
# importing it would leave the table missing (BUG-05).
run_mysql "$DATABASE" < database/003_password_resets.sql
run_mysql "$DATABASE" -e "INSERT IGNORE INTO schema_migrations (version) VALUES ('001'), ('002'), ('003');"

# 004 was previously applied manually on some existing databases (and is
# already contained in 001 for fresh installs): seed it when the column
# it adds is already present so the ALTER does not run twice.
HAS_RENEWALS=$(run_mysql -N "$DATABASE" -e "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'loans' AND COLUMN_NAME = 'renewals_count';")
if [ "$HAS_RENEWALS" -gt 0 ]; then
  run_mysql "$DATABASE" -e "INSERT IGNORE INTO schema_migrations (version) VALUES ('004');"
fi

# Same seeding for later migrations whose columns fresh 001 installs
# already contain (006 returned_by, 007 fine_status).
HAS_RETURNED_BY=$(run_mysql -N "$DATABASE" -e "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'loans' AND COLUMN_NAME = 'returned_by';")
if [ "$HAS_RETURNED_BY" -gt 0 ]; then
  run_mysql "$DATABASE" -e "INSERT IGNORE INTO schema_migrations (version) VALUES ('006');"
fi

# 007 is a multi-ALTER file: seed it only when every column and the FK
# are present, so a partially applied 007 is not silently skipped (BUG-10).
FINE_COLUMN_COUNT=$(run_mysql -N "$DATABASE" -e "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'loans' AND COLUMN_NAME IN ('fine_status', 'fine_paid_at', 'fine_waived_by', 'fine_payment_method');")
FINE_FK_COUNT=$(run_mysql -N "$DATABASE" -e "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'loans' AND CONSTRAINT_NAME = 'fk_loans_fine_waiver';")
if [ "$FINE_COLUMN_COUNT" -eq 4 ] && [ "$FINE_FK_COUNT" -eq 1 ]; then
  run_mysql "$DATABASE" -e "INSERT IGNORE INTO schema_migrations (version) VALUES ('007');"
fi

HAS_PW_CHANGED=$(run_mysql -N "$DATABASE" -e "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'password_changed_at';")
if [ "$HAS_PW_CHANGED" -gt 0 ]; then
  run_mysql "$DATABASE" -e "INSERT IGNORE INTO schema_migrations (version) VALUES ('008');"
fi

for file in database/0*.sql; do
  version="$(basename "$file" | cut -d_ -f1)"
  if [ "$version" -lt 4 ]; then
    continue
  fi
  APPLIED=$(run_mysql -N "$DATABASE" -e "SELECT COUNT(*) FROM schema_migrations WHERE version = '$version';")
  if [ "$APPLIED" -gt 0 ]; then
    echo "Skipping $file (already applied)"
    continue
  fi
  echo "Applying $file"
  run_mysql "$DATABASE" < "$file"
  run_mysql "$DATABASE" -e "INSERT INTO schema_migrations (version) VALUES ('$version');"
done

echo "Migrations complete."
