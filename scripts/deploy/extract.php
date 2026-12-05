<?php

/**
 * فكّ ضغط مجزّأ لحزمة الرفع على استضافة بلا SSH.
 *
 * يُرفع مؤقتاً إلى public/_deploy.php ويُحذف بعد التركيب.
 * يتطلب توكن 32 حرفاً، ويوقف العمل نهائياً إذا حُذف التوكن من الملف.
 *
 * الاستخدام:
 *   /_deploy.php?t=TOKEN&o=0&n=400   → يفكّ 400 عنصراً بدءاً من الفهرس o
 * ويُرجع JSON فيه next (الفهرس التالي) وdone.
 *
 * ملاحظة أمنية: الملف لا يستطيع استقبال اسم ملف من المستخدم، فمساره ثابت.
 */

declare(strict_types=1);

$token = '__DEPLOY_TOKEN__';

// يعمل الملف سواء وُضع في جذر الموقع أو داخل public/:
// إن كان الأرشيف بجانبه فالجذر هو مجلده، وإلا فهو المجلد الأعلى.
$dest = is_file(__DIR__.'/rosookh.zip') ? __DIR__ : dirname(__DIR__);
$zipPath = $dest.'/rosookh.zip';

// التوكن يُحقن عند الرفع؛ طوله 32 حرفاً على الأقل وإلا فسكربت غير مفعّل.
if (strlen($token) < 32) {
    http_response_code(404);
    exit;
}

if (($_GET['a'] ?? '') === 'ping') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'pong' => true,
        'php' => PHP_VERSION,
        'zip' => is_file($zipPath) ? filesize($zipPath) : 0,
        'dir' => basename($dest),
        'writable' => is_writable($dest),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (! hash_equals($token, (string) ($_GET['t'] ?? ''))) {
    http_response_code(404);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (! is_file($zipPath)) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'message' => 'archive not found'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (! class_exists('ZipArchive')) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'zip extension missing'], JSON_UNESCAPED_UNICODE);
    exit;
}

@set_time_limit(0);
ignore_user_abort(true);

$offset = max(0, (int) ($_GET['o'] ?? 0));
$limit = min(1000, max(1, (int) ($_GET['n'] ?? 400)));

$zip = new ZipArchive;

if ($zip->open($zipPath) !== true) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'cannot open archive'], JSON_UNESCAPED_UNICODE);
    exit;
}

$total = $zip->numFiles;
$processed = 0;
$written = 0;
$errors = [];
$index = $offset;

while ($index < $total && $processed < $limit) {
    $name = (string) $zip->getNameIndex($index);
    $index++;
    $processed++;

    if ($name === '' || str_contains($name, '..') || str_starts_with($name, '/')) {
        $errors[] = $name;

        continue;
    }

    // ملف .htaccess الجذري يُرفع منفصلاً بعد فكّ الضغط (حتى تبقى هذه الصفحة متاحة).
    if ($name === '.htaccess') {
        continue;
    }

    $target = $dest.'/'.$name;

    if (str_ends_with($name, '/')) {
        @mkdir(rtrim($target, '/'), 0755, true);

        continue;
    }

    $dir = dirname($target);

    if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
        $errors[] = $name;

        continue;
    }

    $source = $zip->getStream($name);

    if ($source === false) {
        $errors[] = $name;

        continue;
    }

    $targetHandle = @fopen($target, 'wb');

    if ($targetHandle === false) {
        fclose($source);
        $errors[] = $name;

        continue;
    }

    stream_copy_to_stream($source, $targetHandle);
    fclose($targetHandle);
    fclose($source);
    $written++;
}

$zip->close();

echo json_encode([
    'ok' => $errors === [],
    'total' => $total,
    'next' => $index,
    'written' => $written,
    'done' => $index >= $total,
    'errors' => array_slice($errors, 0, 20),
], JSON_UNESCAPED_UNICODE);
