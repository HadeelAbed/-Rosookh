<?php

/**
 * يكمل فكّ ضغط الحزمة على السيرفر دفعة بعد دفعة.
 *
 *   php scripts/deploy/run-extract.php [URL أساسي]
 *
 * يقرأ التوكن من var/deploy/token.txt، ويطبع التقدّم فقط.
 */

declare(strict_types=1);

require __DIR__.'/http.php';

$root = dirname(__DIR__, 2);
$token = trim((string) @file_get_contents($root.'/var/deploy/token.txt'));

if ($token === '') {
    fwrite(STDERR, "✗ لا يوجد توكن في var/deploy/token.txt\n");
    exit(1);
}

$base = rtrim($argv[1] ?? 'http://rosookh.byethost5.com/_deploy.php', '/');

// حلّ التحدي أول مرة ثم أعد استخدام الكوكي
$jar = [];
$first = httpGet($base.'?t='.$token.'&o=0&n=1', $jar);

if ($first['status'] !== 200) {
    fwrite(STDERR, "✗ HTTP {$first['status']} من $base\n".substr($first['body'], 0, 400)."\n");
    exit(1);
}

$offset = 0;
$total = 0;
$errors = [];
$rounds = 0;

while (true) {
    $result = httpGet($base.'?t='.$token.'&o='.$offset.'&n=400', $jar);

    if ($result['status'] !== 200) {
        fwrite(STDERR, "✗ توقف عند $offset — HTTP {$result['status']}\n".substr($result['body'], 0, 400)."\n");
        exit(1);
    }

    $data = json_decode($result['body'], true);

    if (! is_array($data) || ! isset($data['next'])) {
        fwrite(STDERR, "✗ رد غير متوقع عند $offset:\n".substr($result['body'], 0, 400)."\n");
        exit(1);
    }

    $offset = (int) $data['next'];
    $total = (int) ($data['total'] ?? 0);
    $errors = array_merge($errors, $data['errors'] ?? []);
    $rounds++;

    echo "  … $offset / $total\n";

    if (! empty($data['done'])) {
        break;
    }
}

echo "✓ اكتمل فكّ الضغط: $offset ملفاً في $rounds دفعة.\n";

if ($errors !== []) {
    echo '⚠ ملفات فشلت ('.count($errors)."):\n  ".implode("\n  ", array_slice($errors, 0, 15))."\n";
}
