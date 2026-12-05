<?php

/**
 * يبني حزمة جاهزة للرفع إلى استضافة مجانية بلا SSH (Byet / InfinityFree / HelioHost):
 *
 *   php scripts/build-release.php
 *
 * الناتج: var/releases/rosookh-free-YYYYMMDD-HHMMSS.zip
 * يحتوي الكود + vendor + public/build، ويستثني الأسرار وملفات التطوير.
 *
 * على السيرفر: ارفع الملف بـFTP (لا يخضع لحد 10MB في مدير الملفات)،
 * فُكّ الضغط في مجلد الموقع، ثم أنشئ قاعدة البيانات واستورد نسخة SQL.
 */
$root = dirname(__DIR__);
$stamp = date('Ymd-His');
$outputDir = $root.'/var/releases';
$output = $outputDir.'/rosookh-free-'.$stamp.'.zip';

if (! class_exists('ZipArchive')) {
    fwrite(STDERR, "إضافة Zip في PHP غير مفعّلة.\n");
    exit(1);
}

if (! is_dir($outputDir) && ! mkdir($outputDir, 0775, true) && ! is_dir($outputDir)) {
    fwrite(STDERR, "تعذّر إنشاء مجلد الإخراج: $outputDir\n");
    exit(1);
}

// ما يُرفع فعلاً
$include = [
    'app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes',
    'vendor', 'artisan', 'composer.json', 'composer.lock', 'README.md',
];

// كل ما لا يجب أن يصل الاستضافة
$excludePatterns = [
    '#^\.git/#',
    '#^node_modules/#',
    '#^tests/#',
    '#^docs/#',
    '#^scripts/#',
    '#^spike/#',
    '#^tools/#',
    '#^var/#',
    '#^public/hot$#',
    '#^storage/logs/#',
    '#^storage/framework/(cache|sessions|views)/#',
    '#^storage/app/google-tts-key.txt$#',
    '#^storage/app/imported-audio/#',
    '#^storage/app/tts-probe\.wav$#',
    '#^\.env$#',
    '#^\.env\.production$#',
    // لا بيانات محلية ولا نسخ قواعد في الحزمة
    '#^database/.*\.(sqlite|sqlite3|sql|sql\.gz)$#i',
    '#^bootstrap/cache/[^/]+\.php$#',
    '#^public/storage$#',
    '#(^|/)\.DS_Store$#',
    '#\.log$#i',
    '#(^|/)admin-password\.txt$#i',
    '#(^|/)installed\.lock$#i',
];

$zip = new ZipArchive;

if ($zip->open($output, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "تعذّر إنشاء الملف: $output\n");
    exit(1);
}

$files = 0;
$bytes = 0;
$skipped = 0;

$addFile = function (string $absolute, string $relative) use ($zip, &$files, &$bytes, $excludePatterns, &$skipped): void {
    foreach ($excludePatterns as $pattern) {
        if (preg_match($pattern, $relative)) {
            $skipped++;

            return;
        }
    }

    if (! is_file($absolute) || is_link($absolute)) {
        return;
    }

    $zip->addFile($absolute, $relative);
    $files++;
    $bytes += filesize($absolute) ?: 0;
};

foreach ($include as $entry) {
    $absolute = $root.'/'.$entry;

    if (is_file($absolute)) {
        $addFile($absolute, $entry);

        continue;
    }

    if (! is_dir($absolute)) {
        fwrite(STDERR, "تحذير: $entry غير موجود\n");

        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($absolute, FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS)
    );

    foreach ($iterator as $file) {
        $path = str_replace('\\', '/', $file->getPathname());
        $relative = ltrim(str_replace(str_replace('\\', '/', $root), '', $path), '/');
        $addFile($path, $relative);
    }
}

// مجلدات لازمة فارغة
foreach (['storage/framework/cache', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'storage/app/public', 'bootstrap/cache'] as $dir) {
    $zip->addEmptyDir($dir);
}

// قالب بيئة الإنتاج (بلا أسرار) داخل الحزمة
$productionEnv = @file_get_contents($root.'/.env.production');

if ($productionEnv !== false) {
    $zip->addFromString('.env.production.example', $productionEnv);
}

// دليل مختصر داخل الحزمة
$zip->addFromString('INSTALL-FREE.txt', implode("\n", [
    'رُسوخ — حزمة استضافة بدون SSH',
    '',
    'هذه الحزمة نظيفة: لا تحتوي .env ولا قاعدة بيانات ولا أي حساب أو كلمة مرور.',
    'الحساب الإداري يُنشأ بعد التركيب من الموقع ثم تُرفع صلاحيته عبر phpMyAdmin.',
    '',
    '1) ارفع هذا الملف بـFTP ثم فُكّ الضغط في مجلد الموقع (خارج public_html إن أمكن).',
    '   إن كان جذر الموقع هو مجلد المشروع، فملف .htaccess في الجذر يوجّه الطلبات إلى public/.',
    '2) أنشئ قاعدة بيانات MySQL من اللوحة.',
    '3) انسخ .env.production.example إلى .env واضبط: APP_ENV=production, APP_DEBUG=false,',
    '   APP_URL=https://نطاقك, APP_KEY (من جهازك: php artisan key:generate --show),',
    '   وبيانات قاعدة البيانات، و SESSION_TABLE=app_sessions.',
    '4) أضف INSTALL_TOKEN=مفتاح-عشوائي-طويل-32 كحرفاً على الأقل.',
    '5) امنح storage و bootstrap/cache صلاحية الكتابة (755).',
    '6) افتح https://نطاقك/install?token=المفتاح واضغط «ابدأ التركيب».',
    '   ينشئ الجداول ويستورد الآيات من Quran.com (يحتاج إنترنت صادراً).',
    '7) بعد الاكتمال احذف INSTALL_TOKEN من .env — الصفحة تُقفل تلقائياً.',
    '',
    'بديل لو كان api.quran.com محجوباً: استورد نسخة SQL جاهزة عبر phpMyAdmin،',
    'ثم احذف INSTALL_TOKEN (أو اتركه — لن تنفّذ خطوات مكررة بلا داعٍ).',
    '',
    'ملاحظة: الاستضافة المجانية قد تحجب البريد الصادر؛ استخدم SMTP خارجي (Brevo) أو أنشئ الحساب يدوياً.',
    '',
    'بُني في: '.date('Y-m-d H:i'),
]));

$zip->close();

// ===== فحص أمان: لا أسرار ولا بيانات في الحزمة =====
$zipCheck = new ZipArchive;
$leaks = [];

if ($zipCheck->open($output) === true) {
    for ($i = 0; $i < $zipCheck->numFiles; $i++) {
        $name = str_replace('\\', '/', (string) $zipCheck->getNameIndex($i));

        $isVendor = str_starts_with($name, 'vendor/');

        $alwaysForbidden = preg_match('#(^|/)(\.env|admin-password\.txt|installed\.lock)$#i', $name)
            || str_contains($name, 'admin-password');

        // ملفات قواعد/مفاتيح خارج vendor فقط — vendor يحتوي أمثلة تطوير غير مستخدمة
        $dataForbidden = ! $isVendor
            && preg_match('#\.(sqlite|sqlite3|sql|sql\.gz|bak|pem|key)$#i', $name);

        if ($alwaysForbidden || $dataForbidden) {
            $leaks[] = $name;
        }
    }

    $zipCheck->close();
}

if ($leaks !== []) {
    @unlink($output);
    fwrite(STDERR, "✗ أُلغيت الحزمة: تحتوي ملفات حساسة:\n  ".implode("\n  ", $leaks)."\n");
    exit(1);
}

echo "✓ فحص الأمان: لا .env ولا قاعدة بيانات ولا ملفات إدارة.\n";

$sizeMb = round(filesize($output) / 1024 / 1024, 1);

echo "الحزمة: $output\n";
echo "الملفات: $files — الحجم: {$sizeMb}MB — المستثنى: $skipped\n";

if ($sizeMb > 100) {
    echo "تنبيه: الحزمة كبيرة. ارفعها بـFTP وليس مدير الملفات (حد الرفع عادة 10MB).\n";
}
