<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LoadTestCommand extends Command
{
    protected $signature = 'load:test
        {--base=http://127.0.0.1:8090 : عنوان الموقع تحت الاختبار}
        {--users=200 : عدد الحسابات التي تسجّل الدخول}
        {--concurrency=10,25,50 : مستويات التوازي (مفصولة بفاصلة)}
        {--seconds=6 : مدة كل مستوى بالثواني}
        {--password=password123 : كلمة سر حسابات الاختبار}';

    protected $description = 'اختبار حمل متزامن (تسجيل دخول حقيقي + مزيج صفحات) ويقيس زمن الاستجابة والإنتاجية';

    private array $loginFailures = [];

    private array $paths = [
        'adult' => [
            ['path' => '/dashboard', 'weight' => 32],
            ['path' => '/dashboard/review', 'weight' => 23],
            ['path' => '/dashboard/progress', 'weight' => 20],
            ['path' => '/dashboard/library', 'weight' => 13],
            ['path' => '/dashboard/library/surah/{surah}', 'weight' => 12],
        ],
        'child' => [
            ['path' => '/kids', 'weight' => 35],
            ['path' => '/kids/review', 'weight' => 25],
            ['path' => '/kids/progress', 'weight' => 20],
            ['path' => '/kids/rewards', 'weight' => 10],
            ['path' => '/kids/tree', 'weight' => 10],
        ],
    ];

    public function handle(): int
    {
        $base = rtrim((string) $this->option('base'), '/');
        $seconds = max(1, (int) $this->option('seconds'));
        $limit = max(1, (int) $this->option('users'));
        $password = (string) $this->option('password');

        $steps = collect(explode(',', (string) $this->option('concurrency')))
            ->map(fn ($value) => (int) trim($value))
            ->filter(fn ($value) => $value > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($steps === []) {
            $steps = [10];
        }

        if (! $this->serverAnswers($base)) {
            $this->error("ما في استجابة من {$base}. شغّل السيرفر أولاً.");

            return self::FAILURE;
        }

        $users = DB::table('users')
            ->where('email', 'like', 'loadtest+%')
            ->where('is_active', true)
            ->orderBy('id')
            ->limit($limit)
            ->get(['email', 'type'])
            ->map(fn ($user) => ['email' => $user->email, 'type' => $user->type])
            ->all();

        if ($users === []) {
            $this->error('ما في حسابات اختبار. شغّل: php artisan load:seed --users=1000');

            return self::FAILURE;
        }

        $this->info("السيرفر: {$base}");
        $this->info('الحسابات: '.count($users).' — مستويات التوازي: '.implode(', ', $steps)." — مدة كل مستوى: {$seconds}s");

        $jarDir = storage_path('framework/loadtest');

        if (! is_dir($jarDir)) {
            mkdir($jarDir, 0777, true);
        }

        $sessions = $this->login($base, $users, $jarDir, $password);

        if ($sessions === []) {
            $this->error('فشل تسجيل الدخول لكل الحسابات. تأكد من seed وأن الحسابات مفعّلة.');

            return self::FAILURE;
        }

        $this->info('نجح تسجيل الدخول: '.count($sessions).'/'.count($users));

        $this->baseline($base, $sessions);

        $rows = [];
        $all = [];

        foreach ($steps as $concurrency) {
            $this->line("↳ {$concurrency} طلب متزامن لمدة {$seconds}s ...");
            $result = $this->runStep($base, $sessions, $concurrency, $seconds);
            $all = array_merge($all, $result['samples']);

            $rows[] = [
                $concurrency,
                $result['count'],
                number_format($result['rps'], 1),
                number_format($result['p50'], 0),
                number_format($result['p95'], 0),
                number_format($result['p99'], 0),
                number_format($result['max'], 0),
                $result['errors'].' ('.number_format($result['error_rate'], 2).'%)',
            ];
        }

        $this->newLine();
        $this->table(
            ['توازي', 'طلبات', 'طلب/ث', 'p50 ms', 'p95 ms', 'p99 ms', 'أقصى ms', 'أخطاء'],
            $rows
        );

        $this->perPathBreakdown($all);

        $best = collect($rows)->sortByDesc(2)->first();

        $this->newLine();
        $this->line('تقدير السعة (بافتراض جلستين بالدقيقة لكل مستخدم ≈ 30 ثانية بين الطلبات):');
        $this->line('  ~ '.number_format($best[2] * 30 / 8).' مستخدم متزامن على أقصى إنتاجية قيست ('.$best[2].' طلب/ث).');

        foreach ($sessions as $session) {
            @unlink($session['jar']);
        }

        return self::SUCCESS;
    }

    private function serverAnswers(string $base): bool
    {
        $ch = curl_init($base.'/up');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return $body !== false && $code < 500;
    }

    /**
     * @param  array<int, array{email: string, type: string}>  $users
     * @return array<int, array{email: string, type: string, jar: string}>
     */
    private function login(string $base, array $users, string $jarDir, string $password): array
    {
        $sessions = [];
        $bar = $this->output->createProgressBar(count($users));
        $bar->start();

        foreach (array_chunk($users, 16) as $chunk) {
            $multi = curl_multi_init();
            $items = [];

            foreach ($chunk as $user) {
                $jar = $jarDir.DIRECTORY_SEPARATOR.md5($user['email']).'.txt';
                @unlink($jar);

                $ch = curl_init($base.'/login');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_COOKIEJAR => $jar,
                    CURLOPT_COOKIEFILE => $jar,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_ENCODING => '',
                    CURLOPT_USERAGENT => 'rosookh-loadtest/1.0',
                ]);
                curl_multi_add_handle($multi, $ch);

                $items[] = ['ch' => $ch, 'user' => $user, 'jar' => $jar];
            }

            $this->drain($multi);

            foreach ($items as &$item) {
                $body = (string) curl_multi_getcontent($item['ch']);
                curl_multi_remove_handle($multi, $item['ch']);

                if (! preg_match('/name="_token"[^>]*value="([^"]+)"/', $body, $match)) {
                    $item['sent'] = false;

                    continue;
                }

                curl_setopt_array($item['ch'], [
                    CURLOPT_URL => $base.'/login',
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => http_build_query([
                        '_token' => $match[1],
                        'email' => $item['user']['email'],
                        'password' => $password,
                    ]),
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_RETURNTRANSFER => true,
                ]);
                curl_multi_add_handle($multi, $item['ch']);
                $item['sent'] = true;
            }
            unset($item);

            $this->drain($multi);

            foreach ($items as $item) {
                $code = (int) curl_getinfo($item['ch'], CURLINFO_RESPONSE_CODE);
                $location = (string) curl_getinfo($item['ch'], CURLINFO_REDIRECT_URL);

                if (($item['sent'] ?? false) && in_array($code, [200, 302], true) && ! str_ends_with($location, '/login')) {
                    $sessions[] = [
                        'email' => $item['user']['email'],
                        'type' => $item['user']['type'],
                        'jar' => $item['jar'],
                    ];
                } else {
                    $this->loginFailures[] = $code.' '.($location ?: '-');
                }

                curl_multi_remove_handle($multi, $item['ch']);
                curl_close($item['ch']);
                $bar->advance();
            }

            curl_multi_close($multi);
        }

        $bar->finish();
        $this->newLine();

        if ($this->loginFailures !== []) {
            $summary = array_count_values($this->loginFailures);
            arsort($summary);
            $parts = [];

            foreach (array_slice($summary, 0, 5, true) as $reason => $count) {
                $parts[] = $count.'× '.$reason;
            }

            $this->warn('أسباب فشل تسجيل الدخول: '.implode(' | ', $parts));
        }

        return $sessions;
    }

    /**
     * قياس بارد لصفحة واحدة من كل نوع قبل مستويات التوازي.
     */
    private function baseline(string $base, array $sessions): void
    {
        $this->newLine();
        $this->line('قياس صفحة واحدة (بارد):');

        foreach (array_keys($this->paths) as $type) {
            $session = collect($sessions)->firstWhere('type', $type);

            if (! $session) {
                continue;
            }

            $path = str_replace('{surah}', '1', $this->paths[$type][0]['path']);
            $ch = curl_init($base.$path);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_COOKIEFILE => $session['jar'],
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => 'rosookh-loadtest/1.0',
            ]);
            curl_exec($ch);
            $time = (float) curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000;
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);

            $this->line(sprintf('  %-28s %d  %s ms', $path, $code, number_format($time, 0)));
        }
    }

    /**
     * @param  array<int, array{email: string, type: string, jar: string}>  $sessions
     * @return array{count: int, rps: float, p50: float, p95: float, p99: float, max: float, errors: int, error_rate: float, samples: array}
     */
    private function runStep(string $base, array $sessions, int $concurrency, int $seconds): array
    {
        $multi = curl_multi_init();
        $byHandle = new \SplObjectStorage;
        $workers = [];
        $samples = [];
        $active = 0;
        $stop = microtime(true) + $seconds;
        $startedAt = microtime(true);

        for ($i = 0; $i < $concurrency; $i++) {
            $session = $sessions[$i % count($sessions)];

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_COOKIEFILE => $session['jar'],
                CURLOPT_COOKIEJAR => $session['jar'],
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => 'rosookh-loadtest/1.0',
                CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml'],
            ]);

            $workers[$i] = ['ch' => $ch, 'session' => $session, 'path' => null];
            $byHandle[$ch] = $i;
        }

        $assign = function (int $index) use (&$workers, &$active, $multi, $base): void {
            $worker = &$workers[$index];
            $path = $this->pickPath($worker['session']['type']);
            $worker['path'] = $path;

            curl_setopt($worker['ch'], CURLOPT_URL, $base.$path);
            curl_multi_add_handle($multi, $worker['ch']);
            $active++;
        };

        foreach (array_keys($workers) as $index) {
            $assign($index);
        }

        while ($active > 0) {
            do {
                $status = curl_multi_exec($multi, $running);
            } while ($status === CURLM_CALL_MULTI_PERFORM);

            while ($info = curl_multi_info_read($multi)) {
                $ch = $info['handle'];
                $index = $byHandle[$ch];
                $worker = $workers[$index];

                $samples[] = [
                    'path' => $worker['path'],
                    'code' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
                    'ms' => (float) curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000,
                ];

                curl_multi_remove_handle($multi, $ch);
                $active--;

                if (microtime(true) < $stop) {
                    $assign($index);
                }
            }

            if ($active > 0) {
                curl_multi_select($multi, 0.05);
            }
        }

        foreach ($workers as $worker) {
            curl_close($worker['ch']);
        }
        curl_multi_close($multi);

        $elapsed = max(0.001, microtime(true) - $startedAt);
        $times = array_map(fn ($sample) => $sample['ms'], $samples);
        sort($times);

        $errors = count(array_filter($samples, fn ($sample) => $sample['code'] < 200 || $sample['code'] >= 400));

        return [
            'count' => count($samples),
            'rps' => count($samples) / $elapsed,
            'p50' => $this->percentile($times, 50),
            'p95' => $this->percentile($times, 95),
            'p99' => $this->percentile($times, 99),
            'max' => $times === [] ? 0 : max($times),
            'errors' => $errors,
            'error_rate' => count($samples) > 0 ? $errors / count($samples) * 100 : 0,
            'samples' => $samples,
        ];
    }

    private function pickPath(string $type): string
    {
        $mix = $this->paths[$type === 'child' ? 'child' : 'adult'];
        $total = array_sum(array_column($mix, 'weight'));
        $roll = random_int(1, $total);

        foreach ($mix as $entry) {
            $roll -= $entry['weight'];

            if ($roll <= 0) {
                return str_replace('{surah}', (string) random_int(1, 20), $entry['path']);
            }
        }

        return str_replace('{surah}', '1', $mix[0]['path']);
    }

    private function perPathBreakdown(array $samples): void
    {
        if ($samples === []) {
            return;
        }

        $grouped = [];

        foreach ($samples as $sample) {
            $grouped[$sample['path']][] = $sample;
        }

        $rows = [];

        foreach ($grouped as $path => $items) {
            $times = array_map(fn ($item) => $item['ms'], $items);
            sort($times);
            $errors = count(array_filter($items, fn ($item) => $item['code'] < 200 || $item['code'] >= 400));

            $rows[] = [
                $path,
                count($items),
                number_format($this->percentile($times, 50), 0),
                number_format($this->percentile($times, 95), 0),
                $errors,
            ];
        }

        usort($rows, fn ($a, $b) => (int) $b[3] <=> (int) $a[3]);

        $this->table(['الصفحة', 'طلبات', 'p50 ms', 'p95 ms', 'أخطاء'], $rows);
    }

    private function percentile(array $sorted, int $p): float
    {
        if ($sorted === []) {
            return 0.0;
        }

        $index = (int) ceil(($p / 100) * count($sorted)) - 1;
        $index = max(0, min($index, count($sorted) - 1));

        return (float) $sorted[$index];
    }

    private function drain($multi): void
    {
        do {
            $status = curl_multi_exec($multi, $running);
        } while ($status === CURLM_CALL_MULTI_PERFORM);

        while ($running && $status === CURLM_OK) {
            curl_multi_select($multi, 0.2);

            do {
                $status = curl_multi_exec($multi, $running);
            } while ($status === CURLM_CALL_MULTI_PERFORM);
        }
    }
}
