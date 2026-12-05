<?php

/**
 * يبني var/deploy/.env الخاص بالسيرفر من إعدادات هذا المشروع.
 *
 *   php scripts/deploy/make-env.php
 *
 * - ينسخ سطور MAIL_* (Brevo) من .env المحلي دون طباعتها.
 * - يولّد APP_KEY و INSTALL_TOKEN عشوائيين ويكتبهما في الملف فقط.
 * - لا يطبع أي سرّ على الشاشة.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$localEnvPath = $root.'/.env';
$outDir = $root.'/var/deploy';
$outPath = $outDir.'/.env';

if (! is_file($localEnvPath)) {
    fwrite(STDERR, "✗ لا يوجد .env محلي لنسخ إعدادات البريد منه.\n");
    exit(1);
}

if (! is_dir($outDir) && ! mkdir($outDir, 0775, true) && ! is_dir($outDir)) {
    fwrite(STDERR, "✗ تعذّر إنشاء $outDir\n");
    exit(1);
}

/** يقرأ .env إلى مصفوفة مفتاح => قيمة (دون تفسير ${...}). */
function parseEnv(string $path): array
{
    $out = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $out[trim($k)] = trim($v);
    }

    return $out;
}

$local = parseEnv($localEnvPath);

$mailKeys = ['MAIL_MAILER', 'MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_ENCRYPTION', 'MAIL_FROM_ADDRESS', 'MAIL_FROM_NAME'];
$mail = [];

foreach ($mailKeys as $key) {
    $value = $local[$key] ?? '';
    // القيم في .env المحلي قد تكون بين علامتي تنصيص؛ نزيلها قبل إعادة كتابتها
    if (strlen($value) > 1 && ($value[0] === '"' || $value[0] === "'") && $value[strlen($value) - 1] === $value[0]) {
        $value = substr($value, 1, -1);
    }
    if ($value === '') {
        fwrite(STDERR, "✗ القيمة $key فارغة في .env المحلي — لا يمكن إرسال بريد التحقق.\n");
        exit(1);
    }
    $mail[$key] = $value;
}

$appKey = 'base64:'.base64_encode(random_bytes(32));
$installToken = bin2hex(random_bytes(24)); // 48 حرفاً

$appUrl = getenv('APP_URL') ?: 'https://rosookh.byethost5.com';
$dbHost = getenv('DB_HOST') ?: 'sql304.byethost5.com';
$dbName = getenv('DB_DATABASE') ?: 'b5_43618615_ROSOOKH';
$dbUser = getenv('DB_USERNAME') ?: 'b5_43618615';
$dbPass = trim((string) @file_get_contents($root.'/var/deploy/password.txt'));

if ($dbPass === '' || str_starts_with($dbPass, 'PASTE')) {
    fwrite(STDERR, "✗ ضع كلمة مرور اللوحة (تُستخدم لقاعدة البيانات أيضاً) في var/deploy/password.txt\n");
    exit(1);
}

$secure = str_starts_with($appUrl, 'https://') ? 'true' : 'false';

// الهروب من علامات التنصيص وعلامة \ قبل وضع القيم بين "..."
$escape = static fn (string $v): string => str_replace(['\\', '"'], ['\\\\', '\\"'], $v);

$username = $escape($mail['MAIL_USERNAME']);
$password = $escape($mail['MAIL_PASSWORD']);
$fromAddress = $escape($mail['MAIL_FROM_ADDRESS']);

$env = <<<ENV
# رُسوخ — إعدادات الإنتاج (محلي فقط — لا يُرفع إلى Git)
APP_NAME=ROSOOKH
APP_ENV=production
APP_KEY=$appKey
APP_DEBUG=false
APP_TIMEZONE=Asia/Riyadh
APP_URL=$appUrl

APP_LOCALE=ar
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=ar_SA

APP_MAINTENANCE_DRIVER=file
APP_MAINTENANCE_STORE=database

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=$dbHost
DB_PORT=3306
DB_DATABASE=$dbName
DB_USERNAME=$dbUser
DB_PASSWORD=$dbPass

SESSION_DRIVER=database
SESSION_LIFETIME=60
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=$secure
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SESSION_TABLE=app_sessions

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync

CACHE_STORE=file
CACHE_PREFIX=rosookh

MAIL_MAILER={$mail['MAIL_MAILER']}
MAIL_HOST={$mail['MAIL_HOST']}
MAIL_PORT={$mail['MAIL_PORT']}
MAIL_USERNAME="{$username}"
MAIL_PASSWORD="{$password}"
MAIL_ENCRYPTION={$mail['MAIL_ENCRYPTION']}
MAIL_FROM_ADDRESS="{$fromAddress}"
MAIL_FROM_NAME="\${APP_NAME}"

FEEDBACK_NOTIFY_EMAIL=

QURAN_API_SOURCE=quran.com
QURAN_DEFAULT_RECITER=ar.mishary_alafasy
QURAN_DEFAULT_RIWAYAH=hafs
QURAN_DEFAULT_SCRIPT=uthmani

CHILD_MODE_ENABLED=true
PARENT_CHILD_LINK_EXPIRY_DAYS=7

AUDIO_RECORDING_ENABLED=true
AUDIO_STORAGE_DRIVER=local
AUDIO_MAX_DURATION_SECONDS=300

VITE_APP_NAME="\${APP_NAME}"

INSTALL_TOKEN=$installToken

ENV;

if (@file_put_contents($outPath, $env) === false) {
    fwrite(STDERR, "✗ تعذّر الكتابة إلى $outPath\n");
    exit(1);
}

chmod($outPath, 0600);

echo "✓ تم إنشاء var/deploy/.env (صلاحيات 600، غير متتبَّع في Git).\n";
echo "  APP_URL=$appUrl — SESSION_SECURE_COOKIE=$secure\n";
echo "  التوكن للتركيب: var/deploy/install-token.txt\n";
file_put_contents($outDir.'/install-token.txt', $installToken);
echo "  لا تُطبع الأسرار هنا. افتح الملف عند الحاجة.\n";
