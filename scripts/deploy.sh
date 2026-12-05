#!/usr/bin/env bash
#
# نشر آمن على السيرفر: نسخة احتياطية ← وضع الصيانة ← سحب الكود ← التبعيات ← الهجرات ← التخزين المؤقت.
# الاستخدام:
#   bash scripts/deploy.sh            # نشر الفرع master
#   BRANCH=main bash scripts/deploy.sh
#   APP_DIR=/home/user/public_html bash scripts/deploy.sh
#
# ملاحظة: لا يلمس هذا السكربت ملفات .env ولا أصوات الحكايات المرفوعة على السيرفر.

set -euo pipefail

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
BRANCH="${BRANCH:-master}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

cd "$APP_DIR"

log() { printf '\n\033[1;36m==> %s\033[0m\n' "$1"; }
warn() { printf '\033[1;33m! %s\033[0m\n' "$1"; }

if [[ ! -f .env ]]; then
    echo "ملف .env غير موجود في $APP_DIR — انسخ .env.production إلى .env واضبط القيم أولاً." >&2
    exit 1
fi

if ! "$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);'; then
    echo "إصدار PHP أقل من 8.2: $("$PHP_BIN" -r 'echo PHP_VERSION;')" >&2
    exit 1
fi

if grep -q '^APP_ENV=production' .env; then
    log "نسخة احتياطية لقاعدة البيانات"
    if ! bash scripts/backup-db.sh; then
        warn "تعذّرت النسخة الاحتياطية — توقّف النشر لتجنّب هجرة بلا رجعة."
        exit 1
    fi
else
    warn "APP_ENV ليست production — تم تخطي النسخة الاحتياطية."
fi

restore() {
    log "إعادة الموقع للعمل"
    "$PHP_BIN" artisan up || true
}
trap restore EXIT

log "وضع الصيانة"
"$PHP_BIN" artisan down --retry=15 --refresh=15 || warn "تعذّر تفعيل وضع الصيانة."

log "سحب آخر الكود من $BRANCH"
git fetch --prune origin
git checkout "$BRANCH"
git pull --ff-only origin "$BRANCH"

log "تثبيت تبعيات الإنتاج"
"$COMPOSER_BIN" install --no-dev --prefer-dist --no-interaction --optimize-autoloader

log "تنفيذ الهجرات"
"$PHP_BIN" artisan migrate --force

log "ربط مجلد التخزين (إن لزم)"
"$PHP_BIN" artisan storage:link || warn "storage:link غير مطلوب أو موجود مسبقاً."

log "إعادة بناء التخزين المؤقت"
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan event:cache

log "ضبط الصلاحيات"
chmod -R ug+rwX storage bootstrap/cache
find storage bootstrap/cache -type d -exec chmod 775 {} \;
find storage bootstrap/cache -type f -exec chmod 664 {} \;
[[ -f .env ]] && chmod 640 .env || true

log "فحص الجاهزية"
"$PHP_BIN" artisan rosookh:production-check || warn "فحص الجاهزية أعاد مشاكل — راجعها قبل إعلان النشر."

trap - EXIT
restore

log "تم النشر"
