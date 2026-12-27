#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env.prod ]; then
    echo "File .env.prod tidak ditemukan."
    exit 1
fi

set -a
# shellcheck disable=SC1091
source .env.prod
set +a

BACKUP_DIR="${BACKUP_DIR:-$(pwd)/backups}"
mkdir -p "${BACKUP_DIR}"

TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
BACKUP_FILE="${BACKUP_DIR}/kms_db_${TIMESTAMP}.sql.gz"

echo "Membuat backup database ke ${BACKUP_FILE}..."
docker compose --env-file .env.prod -f docker-compose.prod.yml exec -T db \
    pg_dump -U "${DB_USERNAME:-kms}" -d "${DB_DATABASE:-kurnia_mandiri_service}" \
    | gzip > "${BACKUP_FILE}"

# Hapus backup lebih lama dari 14 hari
find "${BACKUP_DIR}" -name "kms_db_*.sql.gz" -type f -mtime +14 -delete

echo "Backup selesai: ${BACKUP_FILE}"
