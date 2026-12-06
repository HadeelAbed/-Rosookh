<?php

/**
 * تشخيص مؤقت للسيرفر (يُحذف بعد الانتهاء).
 *
 *   /_diag.php?t=TOKEN             → ملخص البيئة
 *   /_diag.php?t=TOKEN&a=log       → آخر أسطر storage/logs/laravel.log
 *   /_diag.php?t=TOKEN&a=boot&u=/  → تشغيل Laravel وطباعة الخطأ الحقيقي
 */

declare(strict_types=1);
use Database\Seeders\AudioFileSeeder;
use Database\Seeders\AyahSeeder;
use Database\Seeders\RecitationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Env;

$token = '__DEPLOY_TOKEN__';

// يعمل الملف في جذر الموقع أو داخل public/
$root = is_file(__DIR__.'/vendor/autoload.php') ? __DIR__ : dirname(__DIR__);

if (strlen($token) < 32 || ! hash_equals($token, (string) ($_GET['t'] ?? ''))) {
    http_response_code(404);
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

$action = (string) ($_GET['a'] ?? 'info');

if ($action === 'lasterr') {
    $files = glob($root.'/storage/logs/*.log') ?: [];
    rsort($files);
    if ($files === []) {
        echo "no log files\n";
        exit;
    }
    $content = (string) file_get_contents($files[0]);
    $position = strrpos($content, '.ERROR: ');

    if ($position === false) {
        echo 'no ERROR entries; file size '.strlen($content)."\n";
        echo substr($content, 0, 600);
        exit;
    }

    echo substr($content, $position, 1400)."\n";
    exit;
}

if ($action === 'log') {
    $files = glob($root.'/storage/logs/*.log') ?: [];
    rsort($files);
    if ($files === []) {
        echo "no log files\n";
        exit;
    }
    $content = (string) file_get_contents($files[0]);
    echo '== '.basename($files[0]).' ('.strlen($content)." bytes) ==\n\n";
    echo substr($content, -12000);
    exit;
}

if ($action === 'boot') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);

    register_shutdown_function(static function (): void {
        $error = error_get_last();
        if ($error !== null) {
            echo "\nFATAL: ".json_encode($error, JSON_UNESCAPED_UNICODE);
            @file_put_contents(__DIR__.'/storage/logs/debug-boot.txt', json_encode($error)."\n", FILE_APPEND);
        }
        echo "\npeak memory: ".round(memory_get_peak_usage(true) / 1048576, 1)."MB\n";
    });

    try {
        echo "step: autoload\n";
        require $root.'/vendor/autoload.php';
        echo "step: bootstrap\n";
        $app = require $root.'/bootstrap/app.php';
        echo "step: kernel\n";
        $kernel = $app->make(Kernel::class);
        echo "step: handle\n";
        $request = Request::create((string) ($_GET['u'] ?? '/'), 'GET');
        $response = $kernel->handle($request);
        echo 'STATUS '.$response->getStatusCode()."\n";
        echo substr((string) $response->getContent(), 0, 800);
    } catch (Throwable $e) {
        echo 'EXCEPTION: '.get_class($e)."\n".$e->getMessage()."\n\n";
        echo $e->getFile().':'.$e->getLine()."\n\n";
        echo substr($e->getTraceAsString(), 0, 1500);
    }
    exit;
}

if ($action === 'cli') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
    register_shutdown_function(static function (): void {
        $error = error_get_last();
        if ($error !== null) {
            echo "\nFATAL: ".json_encode($error, JSON_UNESCAPED_UNICODE);
        }
    });

    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';

    $cmd = (string) ($_GET['cmd'] ?? 'migrate');
    $allowed = [
        'migrate' => ['migrate', ['--force' => true]],
        'status' => ['migrate:status', []],
        'content' => ['db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]],
        'surahs' => ['db:seed', ['--class' => SurahSeeder::class, '--force' => true]],
        'recitations' => ['db:seed', ['--class' => RecitationSeeder::class, '--force' => true]],
        'ayahs' => ['db:seed', ['--class' => AyahSeeder::class, '--force' => true]],
        'audio' => ['db:seed', ['--class' => AudioFileSeeder::class, '--force' => true]],
        'stories' => ['quran:import-kids-content', []],
        'stories-only' => ['quran:import-kids-content', ['--stories' => true]],
        'stories-force' => ['quran:import-kids-content', ['--force' => true]],
        'link' => ['storage:link', []],
        'config' => ['config:cache', []],
        'views' => ['view:cache', []],
        'routes' => ['route:cache', []],
        'clear' => ['optimize:clear', []],
    ];

    if (! isset($allowed[$cmd])) {
        echo 'unknown cmd. allowed: '.implode(', ', array_keys($allowed))."\n";
        exit;
    }

    [$command, $arguments] = $allowed[$cmd];

    try {
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        $kernel->bootstrap();
        echo "console bootstrapped\n";
        $started = microtime(true);
        $code = $kernel->call($command, $arguments);
        echo 'exit='.$code.' in '.round(microtime(true) - $started, 1)."s\n\n";
        echo substr($kernel->output(), 0, 4000);
    } catch (Throwable $e) {
        echo 'EXCEPTION: '.get_class($e).'\n'.$e->getMessage()."\n".$e->getFile().':'.$e->getLine()."\n";
    }
    exit;
}

if ($action === 'fix2fa') {
    // يُفرغ أي أسرار مصادقة ثنائية قديمة مشفّرة بمفتاح سابق (تسبب «The MAC is invalid»)
    $env = (string) file_get_contents($root.'/.env');
    preg_match('/^DB_HOST=(.*)$/m', $env, $h);
    preg_match('/^DB_DATABASE=(.*)$/m', $env, $d);
    preg_match('/^DB_USERNAME=(.*)$/m', $env, $u);
    preg_match('/^DB_PASSWORD=(.*)$/m', $env, $p);

    $pdo = new PDO(
        'mysql:host='.trim($h[1]).';dbname='.trim($d[1]).';charset=utf8mb4',
        trim($u[1]),
        trim($p[1]),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    $targets = array_values(array_intersect(
        ['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_method'],
        $columns
    ));

    if ($targets === []) {
        echo "no two-factor columns\n";
        exit;
    }

    $set = implode(', ', array_map(static fn (string $c): string => "`$c` = NULL", $targets));
    $affected = $pdo->exec('UPDATE users SET '.$set);

    echo 'cleared: '.implode(', ', $targets).' — rows: '.$affected."\n";

    // تنظيف كاش Spatie/الإعدادات
    foreach (glob($root.'/storage/framework/cache/data/*') ?: [] as $entry) {
        if (is_file($entry)) {
            @unlink($entry);
        }
    }
    echo "cache cleared\n";
    exit;
}

if ($action === 'clean') {
    // يحذف كل بيانات الحسابات التجريبية ويُبقي حساب المدير فقط.
    $env = (string) file_get_contents($root.'/.env');
    preg_match('/^DB_HOST=(.*)$/m', $env, $h);
    preg_match('/^DB_DATABASE=(.*)$/m', $env, $d);
    preg_match('/^DB_USERNAME=(.*)$/m', $env, $u);
    preg_match('/^DB_PASSWORD=(.*)$/m', $env, $p);

    $pdo = new PDO(
        'mysql:host='.trim($h[1]).';dbname='.trim($d[1]).';charset=utf8mb4',
        trim($u[1]),
        trim($p[1]),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $adminId = (int) $pdo->query('SELECT id FROM users WHERE type = "admin" ORDER BY id DESC LIMIT 1')->fetchColumn();

    if ($adminId === 0) {
        http_response_code(409);
        echo "✗ لا يوجد حساب مدير — ألغيت التنظيف\n";
        exit;
    }

    $tables = [
        'session_ayahs', 'review_queue', 'plan_items', 'memorization_plans', 'sessions',
        'saved_ayahs', 'achievements', 'tasmee_progress', 'encouragements', 'feedback',
        'parent_child', 'profiles', 'adult_profiles', 'child_profiles', 'parent_profiles',
        'password_reset_tokens', 'app_sessions', 'model_has_permissions', 'model_has_roles',
    ];

    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');

    foreach ($tables as $table) {
        try {
            $pdo->exec('DELETE FROM `'.$table.'`');
            echo "cleared $table\n";
        } catch (Throwable $e) {
            echo "skip $table (".substr($e->getMessage(), 0, 60).")\n";
        }
    }

    $deleted = $pdo->prepare('DELETE FROM users WHERE id <> ?');
    $deleted->execute([$adminId]);
    echo 'deleted users: '.$deleted->rowCount()."\n";

    $roleId = (int) $pdo->query('SELECT id FROM roles WHERE name = "admin" AND guard_name = "web"')->fetchColumn();
    $pdo->prepare('INSERT INTO model_has_roles (role_id, model_type, model_id) VALUES (?, ?, ?)')
        ->execute([$roleId, 'App\\Models\\User', $adminId]);

    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

    echo 'remaining users: '.$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()."\n";
    echo 'admin id: '.$adminId."\n";
    exit;
}

if ($action === 'sessionclear') {
    $env = (string) file_get_contents($root.'/.env');
    preg_match('/^DB_HOST=(.*)$/m', $env, $h);
    preg_match('/^DB_DATABASE=(.*)$/m', $env, $d);
    preg_match('/^DB_USERNAME=(.*)$/m', $env, $u);
    preg_match('/^DB_PASSWORD=(.*)$/m', $env, $p);

    $pdo = new PDO(
        'mysql:host='.trim($h[1]).';dbname='.trim($d[1]).';charset=utf8mb4',
        trim($u[1]),
        trim($p[1]),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $deleted = $pdo->exec('DELETE FROM app_sessions');
    echo "app_sessions deleted: $deleted\n";
    exit;
}

if ($action === 'stats') {
    $env = (string) file_get_contents($root.'/.env');
    preg_match('/^DB_HOST=(.*)$/m', $env, $h);
    preg_match('/^DB_DATABASE=(.*)$/m', $env, $d);
    preg_match('/^DB_USERNAME=(.*)$/m', $env, $u);
    preg_match('/^DB_PASSWORD=(.*)$/m', $env, $p);

    $pdo = new PDO(
        'mysql:host='.trim($h[1]).';dbname='.trim($d[1]).';charset=utf8mb4',
        trim($u[1]),
        trim($p[1]),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    foreach (['users', 'surahs', 'ayahs', 'recitations', 'audio_files', 'surah_stories', 'ayah_tafsirs', 'roles', 'permissions', 'app_sessions', 'sessions'] as $table) {
        try {
            echo $table.': '.$pdo->query('SELECT COUNT(*) FROM `'.$table.'`')->fetchColumn()."\n";
        } catch (Throwable $e) {
            echo $table.': (missing)\n';
        }
    }

    echo 'emails: ';
    foreach ($pdo->query('SELECT email, type FROM users ORDER BY id') as $row) {
        echo $row['email'].'('.$row['type'].') ';
    }
    echo "\n";

    echo 'users by type: ';
    foreach ($pdo->query('SELECT type, COUNT(*) c FROM users GROUP BY type') as $row) {
        echo $row['type'].'='.$row['c'].' ';
    }
    echo "\n";
    exit;
}

if ($action === 'smtp') {
    $env = (string) file_get_contents($root.'/.env');
    preg_match('/^MAIL_HOST=(.*)$/m', $env, $h);
    $host = trim($h[1] ?? '');

    foreach ([587, 465, 2525] as $port) {
        $started = microtime(true);
        $socket = @fsockopen($host, $port, $errno, $errstr, 8);
        if ($socket) {
            $banner = trim((string) fgets($socket, 256));
            fclose($socket);
            echo "$host:$port OK ".round((microtime(true) - $started) * 1000).'ms — '.substr($banner, 0, 80)."\n";
        } else {
            echo "$host:$port FAIL — $errno $errstr\n";
        }
    }
    exit;
}

if ($action === 'admin') {
    // يُستقبل هاش bcrypt فقط — كلمة المرور لا تُرسل إلى السيرفر.
    $email = trim((string) ($_POST['email'] ?? ''));
    $name = trim((string) ($_POST['name'] ?? 'مدير رُسوخ'));
    $hash = trim((string) ($_POST['hash'] ?? ''));

    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($hash) < 55) {
        http_response_code(422);
        echo "invalid input\n";
        exit;
    }

    $env = (string) file_get_contents($root.'/.env');
    preg_match('/^DB_HOST=(.*)$/m', $env, $h);
    preg_match('/^DB_DATABASE=(.*)$/m', $env, $d);
    preg_match('/^DB_USERNAME=(.*)$/m', $env, $u);
    preg_match('/^DB_PASSWORD=(.*)$/m', $env, $p);

    try {
        $pdo = new PDO(
            'mysql:host='.trim($h[1]).';dbname='.trim($d[1]).';charset=utf8mb4',
            trim($u[1]),
            trim($p[1]),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $now = date('Y-m-d H:i:s');
        $pdo->prepare(
            'INSERT INTO users (name, email, email_verified_at, password, type, is_active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, 1, ?, ?)
             ON DUPLICATE KEY UPDATE password = VALUES(password), type = "admin", email_verified_at = VALUES(email_verified_at), is_active = 1, updated_at = VALUES(updated_at)'
        )->execute([$name, $email, $now, $hash, 'admin', $now, $now]);

        $id = (int) $pdo->query('SELECT id FROM users WHERE email = '.$pdo->quote($email))->fetchColumn();
        $roleId = (int) $pdo->query('SELECT id FROM roles WHERE name = "admin" AND guard_name = "web"')->fetchColumn();

        if ($roleId === 0) {
            echo "✗ دور admin غير موجود — شغّل خطوة content أولاً\n";
            exit;
        }

        $pdo->prepare('DELETE FROM model_has_roles WHERE model_type = ? AND model_id = ?')
            ->execute(['App\\Models\\User', $id]);
        $pdo->prepare('INSERT INTO model_has_roles (role_id, model_type, model_id) VALUES (?, ?, ?)')
            ->execute([$roleId, 'App\\Models\\User', $id]);

        @unlink($root.'/storage/framework/cache/data');

        echo '✓ admin ready: id='.$id.' role='.$roleId."\n";
    } catch (Throwable $e) {
        http_response_code(500);
        echo 'EXCEPTION: '.$e->getMessage()."\n";
    }
    exit;
}

if ($action === 'dbhosts') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);

    $env = (string) file_get_contents($root.'/.env');
    preg_match('/^DB_DATABASE=(.*)$/m', $env, $d);
    preg_match('/^DB_USERNAME=(.*)$/m', $env, $u);
    preg_match('/^DB_PASSWORD=(.*)$/m', $env, $p);

    $hosts = ['localhost', '127.0.0.1', 'sql304.byethost5.com', 'sql304.byethost.com', 'sql.byethost5.com'];

    foreach ($hosts as $host) {
        $ip = @gethostbyname($host);
        echo str_pad($host, 26).' dns='.($ip === $host ? 'FAIL' : $ip).'  ';

        $started = microtime(true);
        $socket = @fsockopen($host, 3306, $errno, $errstr, 6);

        if ($socket) {
            fclose($socket);
            echo 'tcp3306=OK '.round((microtime(true) - $started) * 1000)."ms\n";
            continue;
        }

        echo 'tcp3306=FAIL ('.$errno.': '.substr((string) $errstr, 0, 40).') '.round((microtime(true) - $started) * 1000)."ms\n";
    }

    echo "\n-- pdo attempts --\n";
    foreach ($hosts as $host) {
        $started = microtime(true);

        try {
            $pdo = new PDO(
                'mysql:host='.$host.';dbname='.trim($d[1]).';charset=utf8mb4',
                trim($u[1]),
                trim($p[1]),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]
            );
            echo $host.': OK users='.$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn().' ('.round(microtime(true) - $started, 1)."s)\n";
        } catch (Throwable $e) {
            echo $host.': '.substr($e->getMessage(), 0, 90).' ('.round(microtime(true) - $started, 1)."s)\n";
        }
    }
    exit;
}

if ($action === 'pwinfo') {
    $env = (string) file_get_contents($root.'/.env');
    preg_match('/^DB_HOST=(.*)$/m', $env, $h);
    preg_match('/^DB_DATABASE=(.*)$/m', $env, $d);
    preg_match('/^DB_USERNAME=(.*)$/m', $env, $u);
    preg_match('/^DB_PASSWORD=(.*)$/m', $env, $p);
    $pdo = new PDO('mysql:host='.trim($h[1]).';dbname='.trim($d[1]).';charset=utf8mb4', trim($u[1]), trim($p[1]), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $row = $pdo->query('SELECT id, email, password, two_factor_secret, two_factor_confirmed_at, two_factor_method, two_factor_recovery_codes, type, is_active, email_verified_at FROM users WHERE type="admin" ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n";
    exit;
}

if ($action === 'env-test') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);

    require $root.'/vendor/autoload.php';

    echo 'putenv exists: '.(function_exists('putenv') ? 'yes' : 'no')."\n";

    try {
        $repository = Env::getRepository();
        $dotenv = Dotenv\Dotenv::create($repository, $root, '.env');
        $dotenv->load();
        echo "env loaded ok\n";
        echo 'APP_ENV='.var_export($_ENV['APP_ENV'] ?? null, true)."\n";
        echo 'APP_KEY set: '.(empty($_ENV['APP_KEY']) ? 'no' : 'yes')."\n";
        echo 'DB_DATABASE='.var_export($_ENV['DB_DATABASE'] ?? null, true)."\n";
        echo 'MAIL_HOST='.var_export($_ENV['MAIL_HOST'] ?? null, true)."\n";
    } catch (Throwable $e) {
        echo 'EXCEPTION '.get_class($e)."\n".$e->getMessage()."\n";
        echo $e->getFile().':'.$e->getLine()."\n";
    }
    exit;
}

if ($action === 'steps') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
    register_shutdown_function(static function (): void {
        $error = error_get_last();
        echo "\nshutdown: ".($error === null ? 'no error' : json_encode($error, JSON_UNESCAPED_UNICODE));
        echo "\nelapsed: ".round(microtime(true) - ($GLOBALS['t0'] ?? microtime(true)), 1)."s\n";
    });
    $GLOBALS['t0'] = microtime(true);

    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $kernel = $app->make(Kernel::class);

    $reflection = new ReflectionClass($kernel);
    $property = $reflection->getProperty('bootstrappers');
    $property->setAccessible(true);

    foreach ($property->getValue($kernel) as $bootstrapper) {
        echo 'boot '.$bootstrapper.' ... ';
        $app->make($bootstrapper)->bootstrap($app);
        echo 'ok ('.round(microtime(true) - $GLOBALS['t0'], 2)."s)\n";
    }

    echo "all bootstrappers done\n";
    exit;
}

if ($action === 'bootstrap-only') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $kernel = $app->make(Kernel::class);
    $method = new ReflectionMethod($kernel, 'bootstrap');
    $method->setAccessible(true);
    $method->invoke($kernel);
    echo "http kernel bootstrapped ok\n";
    exit;
}

echo 'PHP '.PHP_VERSION."\n";
echo 'root writable: '.(is_writable($root) ? 'yes' : 'no')."\n";
echo '.env: '.(is_file($root.'/.env') ? 'yes ('.filesize($root.'/.env').' bytes)' : 'no')."\n";
echo 'vendor: '.(is_dir($root.'/vendor') ? 'yes' : 'no')."\n";
echo 'storage writable: '.(is_writable($root.'/storage') ? 'yes' : 'no')."\n";
echo 'bootstrap/cache writable: '.(is_writable($root.'/bootstrap/cache') ? 'yes' : 'no')."\n";
echo 'installed.lock: '.(is_file($root.'/storage/app/installed.lock') ? 'yes' : 'no')."\n";
echo 'disable_functions: '.(ini_get('disable_functions') ?: '(none)')."\n";
echo 'max_execution_time: '.ini_get('max_execution_time')."\n";
echo 'memory_limit: '.ini_get('memory_limit')."\n";

if (is_file($root.'/.env')) {
    $env = (string) file_get_contents($root.'/.env');
    preg_match('/^DB_HOST=(.*)$/m', $env, $h);
    preg_match('/^DB_DATABASE=(.*)$/m', $env, $d);
    preg_match('/^DB_USERNAME=(.*)$/m', $env, $u);
    preg_match('/^DB_PASSWORD=(.*)$/m', $env, $p);

    try {
        $pdo = new PDO(
            'mysql:host='.trim($h[1] ?? '').';dbname='.trim($d[1] ?? '').';charset=utf8mb4',
            trim($u[1] ?? ''),
            trim($p[1] ?? ''),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]
        );
        echo 'DB connect: OK ('.$pdo->query('SELECT VERSION()')->fetchColumn().")\n";
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        echo 'tables: '.count($tables)."\n";
        echo 'table list: '.implode(', ', array_slice($tables, 0, 40))."\n";
    } catch (Throwable $e) {
        echo 'DB connect: FAIL — '.$e->getMessage()."\n";
    }
}
