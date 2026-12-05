<?php

/**
 * ينشئ حساب المدير على السيرفر.
 *
 *   php scripts/deploy/create-admin.php [البريد] [الاسم]
 *
 * - كلمة المرور تُولّد محلياً وتُحفظ في var/deploy/admin-password.txt (غير متتبَّع).
 * - يُرسل إلى السيرفر هاش bcrypt فقط، لا كلمة المرور.
 */

declare(strict_types=1);

require __DIR__.'/http.php';

$root = dirname(__DIR__, 2);
$token = trim((string) @file_get_contents($root.'/var/deploy/token.txt'));
$passwordFile = $root.'/var/deploy/admin-password.txt';

if ($token === '') {
    fwrite(STDERR, "✗ لا يوجد توكن في var/deploy/token.txt\n");
    exit(1);
}

$email = $argv[1] ?? 'hadeeliug@gmail.com';
$name = $argv[2] ?? 'مدير رُسوخ';

// كلمة مرور قوية: 18 حرفاً من حروف وأرقام بلا رموز ملتبسة
$alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$password = '';

for ($i = 0; $i < 18; $i++) {
    $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
}

$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

file_put_contents($passwordFile, $email."\n".$password."\n");
chmod($passwordFile, 0600);

$jar = [];
$result = httpPost(
    'http://rosookh.byethost5.com/_diag.php?t='.$token.'&a=admin',
    ['email' => $email, 'name' => $name, 'hash' => $hash],
    $jar
);

echo "HTTP {$result['status']}\n";
echo substr($result['body'], 0, 400)."\n";

if ($result['status'] === 200 && str_contains($result['body'], 'admin ready')) {
    echo "✓ كُتبت بيانات الدخول في var/deploy/admin-password.txt (لن تُطبع هنا).\n";
}
