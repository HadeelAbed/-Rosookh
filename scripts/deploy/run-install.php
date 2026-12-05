<?php

/**
 * يشغّل خطوات التركيب على السيرفر بالترتيب.
 *
 *   php scripts/deploy/run-install.php [URL أساسي]
 *
 * يتوقف عند أول خطوة فاشلة ويطبع رسالتها.
 */

declare(strict_types=1);

require __DIR__.'/http.php';

$root = dirname(__DIR__, 2);
$token = trim((string) @file_get_contents($root.'/var/deploy/install-token.txt'));

if ($token === '') {
    fwrite(STDERR, "✗ لا يوجد توكن تركيب في var/deploy/install-token.txt\n");
    exit(1);
}

$base = rtrim($argv[1] ?? 'http://rosookh.byethost5.com', '/');
$steps = array_slice($argv, 2) ?: ['migrate', 'content', 'ayahs', 'audio', 'stories', 'finish'];

$jar = [];
$page = httpGet($base.'/install?token='.urlencode($token), $jar);
echo "صفحة التركيب: HTTP {$page['status']}\n";

if ($page['status'] !== 200) {
    fwrite(STDERR, substr($page['body'], 0, 500)."\n");
    exit(1);
}

foreach ($steps as $step) {
    $started = microtime(true);
    $result = httpPost($base.'/install', ['token' => $token, 'step' => $step], $jar);
    $elapsed = round(microtime(true) - $started, 1);
    $data = json_decode($result['body'], true);

    if ($result['status'] === 200 && is_array($data) && ! empty($data['ok'])) {
        $output = trim((string) ($data['output'] ?? ''));
        echo "✓ $step ({$elapsed}s)".($output !== '' ? ': '.substr(str_replace("\n", ' | ', $output), 0, 220) : '')."\n";

        continue;
    }

    fwrite(STDERR, "✗ $step — HTTP {$result['status']} ({$elapsed}s)\n".substr($result['body'], 0, 600)."\n");
    exit(1);
}

echo "✓ اكتملت كل الخطوات.\n";
