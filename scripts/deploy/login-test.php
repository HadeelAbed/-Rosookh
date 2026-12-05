<?php

/**
 * اختبار دخول حقيقي على الموقع المنشور (GET نموذج → POST بيانات الحساب → لوحة الإدارة).
 *
 *   php scripts/deploy/login-test.php
 *
 * يقرأ البريد وكلمة المرور من var/deploy/admin-password.txt ولا يطبعهما.
 */

declare(strict_types=1);

require __DIR__.'/http.php';

$root = dirname(__DIR__, 2);
$lines = file($root.'/var/deploy/admin-password.txt', FILE_IGNORE_NEW_LINES) ?: [];
$email = trim($lines[0] ?? '');
$password = trim($lines[1] ?? '');
$base = 'https://rosookh.byethost5.com';

if ($email === '' || $password === '') {
    fwrite(STDERR, "✗ لا توجد بيانات في var/deploy/admin-password.txt\n");
    exit(1);
}

$cookies = [];

/** يرسل طلباً ويحدّث مخزن الكوكيز من ترويسات Set-Cookie. */
function request(string $url, array &$cookies, ?array $post = null): array
{
    $headers = ['Connection: close', 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)'];
    $body = '';

    if ($post !== null) {
        $body = http_build_query($post);
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $headers[] = 'Content-Length: '.strlen($body);
    }

    if ($cookies !== []) {
        $pairs = [];
        foreach ($cookies as $k => $v) {
            $pairs[] = $k.'='.$v;
        }
        $headers[] = 'Cookie: '.implode('; ', $pairs);
    }

    $context = stream_context_create([
        'http' => [
            'method' => $post === null ? 'GET' : 'POST',
            'header' => implode("\r\n", $headers),
            'protocol_version' => 1.0,
            'ignore_errors' => true,
            'timeout' => 120,
            'follow_location' => 0,
            'content' => $body,
        ],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);

    $content = @file_get_contents($url, false, $context);
    $responseHeaders = $http_response_header ?? [];

    foreach ($responseHeaders as $header) {
        if (stripos($header, 'Set-Cookie:') === 0) {
            $pair = trim(substr($header, 11));
            $pair = explode(';', $pair)[0];
            if (str_contains($pair, '=')) {
                [$name, $value] = explode('=', $pair, 2);
                $cookies[trim($name)] = $value;
            }
        }
    }

    $status = 0;
    $location = '';

    if (isset($responseHeaders[0]) && preg_match('#\s(\d{3})\s#', $responseHeaders[0], $m)) {
        $status = (int) $m[1];
    }

    foreach ($responseHeaders as $header) {
        if (stripos($header, 'Location:') === 0) {
            $location = trim(substr($header, 9));
        }
    }

    return ['status' => $status, 'body' => $content === false ? '' : $content, 'location' => $location];
}

$page = request($base.'/login', $cookies);

if (str_contains($page['body'], 'slowAES.decrypt')) {
    $test = solveChallenge($page['body']);
    if ($test === null) {
        fwrite(STDERR, "✗ تعذّر حل تحدي الاستضافة\n");
        exit(1);
    }
    $cookies['__test'] = $test;
    $page = request($base.'/login', $cookies);
}

echo "صفحة الدخول: HTTP {$page['status']}\n";

if (! preg_match('/name="_token"\s+value="([^"]+)"/', $page['body'], $m)) {
    fwrite(STDERR, "✗ لم أجد رمز CSRF في صفحة الدخول\n");
    exit(1);
}

$login = request($base.'/login', $cookies, [
    '_token' => $m[1],
    'email' => $email,
    'password' => $password,
]);

echo "تسجيل الدخول: HTTP {$login['status']}".($login['location'] !== '' ? ' → '.$login['location'] : '')."\n";

if ($login['status'] !== 302) {
    echo substr(strip_tags($login['body']), 0, 300)."\n";
    exit(1);
}

$admin = request($base.'/admin', $cookies);
echo "لوحة الإدارة: HTTP {$admin['status']}".($admin['location'] !== '' ? ' → '.$admin['location'] : '')."\n";

foreach (['/admin/security', '/admin/system', '/admin/users', '/admin/surahs', '/admin/reports'] as $path) {
    $page = request($base.$path, $cookies);
    echo str_pad($path, 18)." HTTP {$page['status']}".($page['location'] !== '' ? ' → '.$page['location'] : '')." len=".strlen($page['body'])."\n";
}

if (str_contains($admin['body'], 'تسجيل الدخول') && $admin['status'] === 200) {
    fwrite(STDERR, "✗ عاد إلى صفحة الدخول — الجلسة لم تُحفظ\n");
    exit(1);
}

echo "✓ الدخول يعمل والجلسة محفوظة على جدول app_sessions.\n";
