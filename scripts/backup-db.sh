#!/usr/bin/env bash
#
# نسخة احتياطية مضغوطة لقاعدة بيانات MySQL في storage/backups
# الاستخدام:
#   bash scripts/backup-db.sh
#   KEEP_DAYS=30 bash scripts/backup-db.sh
#
# يقرأ بيانات الاتصال من .env عبر PHP، فلا تظهر كلمة المرور في قائمة العمليات.

set -euo pipefail

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
PHP_BIN="${PHP_BIN:-php}"
KEEP_DAYS="${KEEP_DAYS:-14}"
BACKUP_DIR="${BACKUP_DIR:-$APP_DIR/storage/backups}"

cd "$APP_DIR"

if [[ ! -f .env ]]; then
    echo "ملف .env غير موجود في $APP_DIR" >&2
    exit 1
fi

# يقرأ القيمة من .env ويزيل علامات الاقتباس المحيطة إن وُجدت
env_value() {
    local value
    value="$(grep -E "^$1=" .env | head -n 1 | cut -d= -f2- || true)"
    value="${value%\"}"
    value="${value#\"}"
    printf '%s' "$value"
}

DB_CONNECTION="$(env_value DB_CONNECTION)"
DB_CONNECTION="${DB_CONNECTION:-mysql}"

if [[ "$DB_CONNECTION" != "mysql" ]]; then
    echo "هذا السكربت يدعم MySQL فقط (DB_CONNECTION=$DB_CONNECTION)." >&2
    exit 1
fi

DB_HOST="$(env_value DB_HOST)"
DB_PORT="$(env_value DB_PORT)"
DB_DATABASE="$(env_value DB_DATABASE)"
DB_USERNAME="$(env_value DB_USERNAME)"
DB_PASSWORD="$(env_value DB_PASSWORD)"

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"

if [[ -z "$DB_DATABASE" || -z "$DB_USERNAME" ]]; then
    echo "بيانات قاعدة البيانات ناقصة في .env" >&2
    exit 1
fi

command -v mysqldump >/dev/null 2>&1 || {
    echo "mysqldump غير مثبّت على هذا الخادم." >&2
    exit 1
}

mkdir -p "$BACKUP_DIR"
STAMP="$(date +%Y%m%d-%H%M%S)"
TARGET="$BACKUP_DIR/rosookh-$STAMP.sql.gz"

# كلمة المرور في ملف مؤقت بصلاحيات 600 بدل سطر الأوامر
DEFAULTS_FILE="$(mktemp)"
chmod 600 "$DEFAULTS_FILE"
trap 'rm -f "$DEFAULTS_FILE"' EXIT

{
    echo "[client]"
    echo "host=$DB_HOST"
    echo "port=$DB_PORT"
    echo "user=$DB_USERNAME"
    echo "password=$DB_PASSWORD"
} > "$DEFAULTS_FILE"

mysqldump --defaults-extra-file="$DEFAULTS_FILE" \
    --single-transaction --quick --skip-lock-tables --no-tablespaces \
    "$DB_DATABASE" | gzip -9 > "$TARGET"

if [[ ! -s "$TARGET" ]]; then
    echo "فشلت النسخة الاحتياطية (الملف فارغ)." >&2
    rm -f "$TARGET"
    exit 1
fi

chmod 640 "$TARGET"

find "$BACKUP_DIR" -name 'rosookh-*.sql.gz' -type f -mtime "+$KEEP_DAYS" -delete

echo "نسخة احتياطية: $TARGET ($(du -h "$TARGET" | cut -f1)) — يُحفظ آخر $KEEP_DAYS يوم."
