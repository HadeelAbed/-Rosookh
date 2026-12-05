#!/bin/sh
#
# تهيئة الحاوية: قرص دائم للملفات المرفوعة، مفتاح تطبيق ثابت، قاعدة البيانات، والكاش.
# كل شيء هنا يجب أن يبقى بعد إعادة النشر، وإلا ضاعت التسجيلات والحكايات.

set -eu

DATA_DIR="${DATA_DIR:-/var/lib/rosookh}"
PORT="${PORT:-8080}"

mkdir -p "$DATA_DIR/audio-stories" "$DATA_DIR/storage-app" "$DATA_DIR/database"

# ---------- 1) ملفات الحكايات (مرفوعة من الموقع + المسجّلة في Git) ----------
# أول تشغيل فقط: ننسخ الأصوات المرفقة مع الصورة إلى القرص الدائم
if [ ! -f "$DATA_DIR/.seeded-audio" ]; then
    if [ -d public/audio/stories ]; then
        cp -a public/audio/stories/. "$DATA_DIR/audio-stories/" 2>/dev/null || true
    fi
    touch "$DATA_DIR/.seeded-audio"
fi

# المجلد داخل الصورة يصبح رابطاً إلى القرص الدائم
rm -rf public/audio/stories
ln -sfn "$DATA_DIR/audio-stories" public/audio/stories

# ---------- 2) storage/app (منها generated-narration.json الذي يُكتب وقت الرفع) ----------
if [ ! -f "$DATA_DIR/.seeded-storage" ]; then
    if [ -d storage/app ]; then
        cp -a storage/app/. "$DATA_DIR/storage-app/" 2>/dev/null || true
    fi
    # لا ننقل مفتاح TTS إلى صورة أو قرص الإنتاج بالخطأ
    rm -f "$DATA_DIR/storage-app/google-tts-key.txt"
    touch "$DATA_DIR/.seeded-storage"
fi

rm -rf storage/app
ln -sfn "$DATA_DIR/storage-app" storage/app

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# ---------- 3) APP_URL من Render إذا لم يُضبط يدوياً ----------
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    APP_URL="$RENDER_EXTERNAL_URL"
    export APP_URL
fi
export APP_URL="${APP_URL:-http://localhost:$PORT}"

# ---------- 4) APP_KEY ثابت على القرص ----------
# مهم: تغيّر المفتاح يفسد الجلسات وأسرار المصادقة الثنائية المشفّرة
if [ -z "${APP_KEY:-}" ]; then
    if [ -f "$DATA_DIR/app.key" ]; then
        APP_KEY="$(cat "$DATA_DIR/app.key")"
    else
        APP_KEY="base64:$(head -c 32 /dev/urandom | base64 | tr -d '\n')"
        printf '%s' "$APP_KEY" > "$DATA_DIR/app.key"
        chmod 600 "$DATA_DIR/app.key"
    fi
    export APP_KEY
fi

# ---------- 5) قاعدة البيانات ----------
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_DATABASE="${DB_DATABASE:-$DATA_DIR/database/database.sqlite}"
    export DB_DATABASE
    mkdir -p "$(dirname "$DB_DATABASE")"
    touch "$DB_DATABASE"
    chown www-data:www-data "$DB_DATABASE" 2>/dev/null || true
fi

# php-fpm يعمل بـwww-data، فيحتاج الكتابة على الملفات والمجلدات (SQLite ينشئ journal بجانب الملف)
chown -R www-data:www-data "$DATA_DIR/audio-stories" "$DATA_DIR/storage-app" "$DATA_DIR/database" 2>/dev/null || true
chmod -R ug+rwX "$DATA_DIR/audio-stories" "$DATA_DIR/storage-app" "$DATA_DIR/database" 2>/dev/null || true

# ---------- 6) التهيئة ----------
php artisan storage:link >/dev/null 2>&1 || true

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

# أول نشر فقط: true ثم أعده false حتى لا تُعاد البيانات الأساسية كل مرة
if [ "${SEED_DATABASE:-false}" = "true" ]; then
    php artisan db:seed --force
    # الحكايات وتفسير الأطفال ليست في DatabaseSeeder، وهي idempotent
    php artisan quran:import-kids-content --force
fi

php artisan config:cache
php artisan view:cache
php artisan event:cache

# ---------- 7) المنفذ الذي يعطيه Render ----------
sed "s/__PORT__/$PORT/g" /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf

exec "$@"
