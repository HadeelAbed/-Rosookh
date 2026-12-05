<?php

/**
 * عميل HTTP صغير يتجاوز تحدي الكوكي (aes.js) في استضافة Byet/InfinityFree.
 *
 *   php scripts/deploy/http.php "https://example.byethost5.com/install?token=..."
 *
 * التحدي يرسل صفحة فيها a و b و c، ويطلب:
 *   __test = hex( AES-128-CBC-decrypt(c, key=a, iv=b) )
 * ثم إعادة الطلب مع الكوكي.
 */

declare(strict_types=1);

function fetch(string $url, array $cookies = []): array
{
    $headers = ['Connection: close', 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)'];

    if ($cookies !== []) {
        $pairs = [];
        foreach ($cookies as $k => $v) {
            $pairs[] = $k.'='.$v;
        }
        $headers[] = 'Cookie: '.implode('; ', $pairs);
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => implode("\r\n", $headers),
            'protocol_version' => 1.0,
            'ignore_errors' => true,
            'timeout' => 300,
            'follow_location' => 0,
        ],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);

    $body = @file_get_contents($url, false, $context);
    $status = 0;

    if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }

    return ['status' => $status, 'body' => $body === false ? '' : $body, 'headers' => $http_response_header ?? []];
}

function solveChallenge(string $html): ?string
{
    if (! preg_match_all('/toNumbers\("([0-9a-fA-F]{32})"\)/', $html, $m) || count($m[1]) < 3) {
        return null;
    }

    [$a, $b, $c] = $m[1];

    $plain = openssl_decrypt(
        hex2bin($c),
        'aes-128-cbc',
        hex2bin($a),
        OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING,
        hex2bin($b)
    );

    if ($plain === false) {
        return null;
    }

    return bin2hex($plain);
}

/**
 * يجلب رابطاً ويحلّ التحدي إن ظهر. يرجع ['status','body'].
 */
function httpGet(string $url, ?array &$cookieJar = null): array
{
    $cookies = $cookieJar ?? [];
    $response = fetch($url, $cookies);

    if (str_contains($response['body'], 'slowAES.decrypt')) {
        $test = solveChallenge($response['body']);

        if ($test === null) {
            return ['status' => 0, 'body' => 'CHALLENGE_UNSOLVED'];
        }

        $cookies['__test'] = $test;
        $cookieJar = $cookies;

        // الكوكي صار معنا؛ أعد الطلب (مع ?i=1 كما يفعل المتصفح)
        $retry = $url.(str_contains($url, '?') ? '&' : '?').'i=1';
        $response = fetch($retry, $cookies);
    }

    $cookieJar = $cookies;

    return ['status' => $response['status'], 'body' => $response['body']];
}

/**
 * طلب POST مع حلّ التحدي عند الحاجة.
 */
function httpPost(string $url, array $fields, ?array &$cookieJar = null): array
{
    $cookies = $cookieJar ?? [];
    $payload = http_build_query($fields);

    $send = function (string $target) use ($payload, &$cookies): array {
        $headers = [
            'Connection: close',
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'Content-Type: application/x-www-form-urlencoded',
            'Content-Length: '.strlen($payload),
        ];
        if ($cookies !== []) {
            $pairs = [];
            foreach ($cookies as $k => $v) {
                $pairs[] = $k.'='.$v;
            }
            $headers[] = 'Cookie: '.implode('; ', $pairs);
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'protocol_version' => 1.0,
                'ignore_errors' => true,
                'timeout' => 600,
                'follow_location' => 0,
                'content' => $payload,
            ],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);

        $body = @file_get_contents($target, false, $context);
        $status = 0;
        if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
            $status = (int) $m[1];
        }

        return ['status' => $status, 'body' => $body === false ? '' : $body];
    };

    $response = $send($url);

    if (str_contains($response['body'], 'slowAES.decrypt')) {
        $test = solveChallenge($response['body']);
        if ($test === null) {
            return ['status' => 0, 'body' => 'CHALLENGE_UNSOLVED'];
        }
        $cookies['__test'] = $test;
        $response = $send($url);
    }

    $cookieJar = $cookies;

    return $response;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    $url = $argv[1] ?? '';
    if ($url === '') {
        fwrite(STDERR, "usage: php http.php URL\n");
        exit(1);
    }
    $result = httpGet($url);
    echo "HTTP {$result['status']}\n";
    echo substr($result['body'], 0, 2000);
    echo "\n";
}
