<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LoadSeedCommand extends Command
{
    protected $signature = 'load:seed
        {--users=1000 : إجمالي الحسابات الوهمية}
        {--clean : احذف حسابات الاختبار وكل بياناتها فقط}';

    protected $description = 'يزرع مستخدمين وهميين ببيانات واقعية (خطط، مهام، جلسات، مراجعات) لاختبار الحمل';

    private const EMAIL_PREFIX = 'loadtest+';

    private const EMAIL_DOMAIN = '@loadtest.rosookh.local';

    private const PASSWORD = 'password123';

    public function handle(): int
    {
        $deleted = $this->cleanup();

        if ($deleted > 0) {
            $this->line("حُذفت {$deleted} حسابات اختبار سابقة.");
        }

        if ($this->option('clean')) {
            $this->info('تم تنظيف بيانات الاختبار.');

            return self::SUCCESS;
        }

        $total = max(1, (int) $this->option('users'));

        $adultsCount = (int) floor($total * 0.80);
        $parentsCount = (int) floor($total * 0.12);
        $childrenCount = max(0, $total - $adultsCount - $parentsCount);

        $accounts = [];

        for ($i = 1; $i <= $adultsCount; $i++) {
            $accounts[] = $this->account('adult-'.$i, 'طالب تجريبي '.$i, 'adult');
        }

        $parentEmails = [];

        for ($i = 1; $i <= $parentsCount; $i++) {
            $account = $this->account('parent-'.$i, 'ولي أمر تجريبي '.$i, 'parent');
            $parentEmails[$account['email']] = true;
            $accounts[] = $account;
        }

        $children = [];

        for ($i = 1; $i <= $childrenCount; $i++) {
            $children[] = $this->account('child-'.$i, 'طفل تجريبي '.$i, 'child');
        }

        // كل ولي أمر له طفل واحد مرتبط
        $parentChildPairs = [];

        foreach (array_keys($parentEmails) as $index => $parentEmail) {
            $childIndex = $index + 1;
            $child = $this->account('parent-child-'.$childIndex, 'طفل '.$childIndex, 'child');
            $accounts[] = $child;
            $parentChildPairs[] = [$parentEmail, $child['email']];
        }

        $accounts = array_merge($accounts, $children);

        $this->info(sprintf(
            'زرع %d حساب (%d طالب، %d ولي أمر + %d طفلهم، %d طفل مستقل)...',
            count($accounts),
            $adultsCount,
            $parentsCount,
            $parentsCount,
            $childrenCount
        ));

        $ids = $this->insertUsers($accounts);
        $this->insertRoles($accounts, $ids);
        $this->insertAdultProfiles($accounts, $ids);
        $this->insertChildProfiles($accounts, $ids);
        $this->insertParentProfiles($accounts, $ids);

        $planUserIds = $this->insertPlans($accounts, $ids);
        $this->insertPlanItems($planUserIds);
        $this->insertSessions($planUserIds);
        $this->insertReviews($planUserIds);
        $this->insertAchievements($accounts, $ids);
        $this->insertParentChildLinks($parentChildPairs, $ids);

        $allIds = array_values($ids);
        $plantIds = $this->planIds();

        $this->newLine();
        $this->table(['الجدول', 'عدد الصفوف لبيانات الاختبار'], [
            ['users', DB::table('users')->where('email', 'like', self::EMAIL_PREFIX.'%')->count()],
            ['memorization_plans', DB::table('memorization_plans')->whereIn('user_id', $allIds)->count()],
            ['plan_items', $plantIds === [] ? 0 : DB::table('plan_items')->whereIn('plan_id', $plantIds)->count()],
            ['sessions', DB::table('sessions')->whereIn('user_id', $allIds)->count()],
            ['review_queue', DB::table('review_queue')->whereIn('user_id', $allIds)->count()],
        ]);

        $this->info('بيانات الدخول: أي بريد من الحسابات أعلاه + كلمة السر: '.self::PASSWORD);

        return self::SUCCESS;
    }

    private function account(string $slug, string $name, string $type): array
    {
        return [
            'email' => self::EMAIL_PREFIX.$slug.self::EMAIL_DOMAIN,
            'name' => $name,
            'type' => $type,
        ];
    }

    private function insertUsers(array $accounts): array
    {
        $hash = Hash::make(self::PASSWORD);
        $now = now()->toDateTimeString();

        foreach (array_chunk($accounts, 300) as $chunk) {
            $rows = [];

            foreach ($chunk as $account) {
                $rows[] = [
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'email_verified_at' => $now,
                    'password' => $hash,
                    'type' => $account['type'],
                    'preferences' => json_encode(['locale' => 'ar']),
                    'last_login_at' => now()->subDays(random_int(0, 5)),
                    'is_active' => 1,
                    'created_at' => now()->subDays(random_int(1, 90)),
                    'updated_at' => $now,
                ];
            }

            DB::table('users')->insert($rows);
        }

        return DB::table('users')
            ->whereIn('email', array_column($accounts, 'email'))
            ->pluck('id', 'email')
            ->all();
    }

    private function insertRoles(array $accounts, array $ids): void
    {
        $roleIds = DB::table('roles')->pluck('id', 'name')->all();
        $rows = [];

        foreach ($accounts as $account) {
            $roleId = $roleIds[$account['type']] ?? null;

            if (! $roleId) {
                continue;
            }

            $rows[] = [
                'role_id' => $roleId,
                'model_type' => 'App\\Models\\User',
                'model_id' => $ids[$account['email']],
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('model_has_roles')->insert($chunk);
        }
    }

    private function insertAdultProfiles(array $accounts, array $ids): void
    {
        $rows = [];

        foreach ($accounts as $account) {
            if ($account['type'] !== 'adult') {
                continue;
            }

            $rows[] = [
                'user_id' => $ids[$account['email']],
                'goal_type' => 'surah',
                'goal_target' => json_encode(['surah_id' => random_int(1, 20)]),
                'daily_target_ayahs' => random_int(2, 6),
                'weekly_target_sessions' => random_int(3, 7),
                'preferred_review_time' => ['morning', 'evening', 'night'][random_int(0, 2)],
                'reminder_enabled' => 1,
                'reminder_time' => '20:00:00',
                'current_streak' => random_int(0, 25),
                'longest_streak' => random_int(5, 60),
                'total_sessions' => random_int(5, 120),
                'total_ayahs_memorized' => random_int(20, 600),
                'last_session_at' => now()->subDays(random_int(0, 6)),
                'created_at' => now()->subDays(random_int(10, 90)),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 400) as $chunk) {
            DB::table('adult_profiles')->insert($chunk);
        }
    }

    private function insertChildProfiles(array $accounts, array $ids): void
    {
        $avatars = ['avatar_1', 'avatar_2', 'avatar_3', 'avatar_4', 'avatar_5', 'avatar_6'];
        $colors = ['#F97316', '#06B6D4', '#EC4899', '#22C55E', '#8B5CF6', '#F59E0B'];
        $rows = [];

        foreach ($accounts as $account) {
            if ($account['type'] !== 'child') {
                continue;
            }

            $points = random_int(0, 800);

            $rows[] = [
                'user_id' => $ids[$account['email']],
                'nickname' => $account['name'],
                'birth_year' => random_int(2011, 2018),
                'avatar_id' => $avatars[random_int(0, 5)],
                'theme_color' => $colors[random_int(0, 5)],
                'companion_id' => 'companion_'.random_int(1, 4),
                'current_level' => min(10, max(1, intdiv($points, 120) + 1)),
                'total_points' => $points,
                'total_stars' => intdiv($points, 4),
                'current_streak' => random_int(0, 20),
                'longest_streak' => random_int(4, 40),
                'last_activity_at' => now()->subDays(random_int(0, 4)),
                'created_at' => now()->subDays(random_int(10, 60)),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 400) as $chunk) {
            DB::table('child_profiles')->insert($chunk);
        }
    }

    private function insertParentProfiles(array $accounts, array $ids): void
    {
        $rows = [];

        foreach ($accounts as $account) {
            if ($account['type'] !== 'parent') {
                continue;
            }

            $rows[] = [
                'user_id' => $ids[$account['email']],
                'notification_preferences' => json_encode(['email' => true, 'weekly_report' => true]),
                'weekly_report_day' => random_int(0, 6),
                'weekly_report_time' => '09:00:00',
                'created_at' => now()->subDays(random_int(10, 60)),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 400) as $chunk) {
            DB::table('parent_profiles')->insert($chunk);
        }
    }

    /**
     * @return array<string, int> user_id => plan_id
     */
    private function insertPlans(array $accounts, array $ids): array
    {
        $surahIds = DB::table('surahs')->orderBy('number')->limit(20)->pluck('id')->all();
        $rows = [];

        foreach ($accounts as $account) {
            if ($account['type'] === 'parent') {
                continue;
            }

            $rows[] = [
                'user_id' => $ids[$account['email']],
                'name' => 'خطة تحميل '.$account['name'],
                'description' => null,
                'type' => 'surah',
                'target_surah_id' => $surahIds[array_rand($surahIds)],
                'daily_target_ayahs' => random_int(2, 5),
                'weekly_target_sessions' => 5,
                'start_date' => now()->subDays(20)->toDateString(),
                'target_end_date' => now()->addDays(60)->toDateString(),
                'status' => 'active',
                'settings' => json_encode(['review_enabled' => true]),
                'created_at' => now()->subDays(20),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table('memorization_plans')->insert($chunk);
        }

        $userIds = array_column($rows, 'user_id');

        return DB::table('memorization_plans')
            ->whereIn('user_id', $userIds)
            ->pluck('id', 'user_id')
            ->all();
    }

    /**
     * @param  array<int, int>  $planIds  user_id => plan_id
     */
    private function insertPlanItems(array $planIds): void
    {
        if ($planIds === []) {
            return;
        }

        $plans = DB::table('memorization_plans')
            ->whereIn('id', array_values($planIds))
            ->get(['id', 'target_surah_id'])
            ->keyBy('id');

        $surahs = DB::table('surahs')->get(['id', 'ayah_count'])->keyBy('id');

        $rows = [];

        foreach ($plans as $plan) {
            $surah = $surahs[$plan->target_surah_id] ?? null;

            if (! $surah) {
                continue;
            }

            $itemsCount = min(10, max(1, (int) $surah->ayah_count));
            $perItem = max(1, intdiv((int) $surah->ayah_count, $itemsCount));

            for ($order = 1; $order <= $itemsCount; $order++) {
                $start = 1 + ($order - 1) * $perItem;
                $end = min($start + $perItem - 1, (int) $surah->ayah_count);

                if ($start > (int) $surah->ayah_count) {
                    break;
                }

                $status = match (true) {
                    $order <= 4 => 'done',
                    $order === 5 => 'in_progress',
                    default => 'pending',
                };

                $rows[] = [
                    'plan_id' => $plan->id,
                    'surah_id' => $plan->target_surah_id,
                    'ayah_start' => $start,
                    'ayah_end' => $end,
                    'ayahs_count' => $end - $start + 1,
                    'target_date' => now()->addDays($order - 5)->toDateString(),
                    'order_index' => $order,
                    'status' => $status,
                    'completed_at' => $status === 'done' ? now()->subDays(10 - $order) : null,
                    'created_at' => now()->subDays(20),
                    'updated_at' => now(),
                ];
            }
        }

        foreach (array_chunk($rows, 400) as $chunk) {
            DB::table('plan_items')->insert($chunk);
        }
    }

    /**
     * @param  array<int, int>  $planIds  user_id => plan_id
     */
    private function insertSessions(array $planIds): void
    {
        $rows = [];

        foreach ($planIds as $userId => $planId) {
            $count = 30;

            for ($i = 0; $i < $count; $i++) {
                $started = now()->subDays(random_int(0, 45))->subMinutes(random_int(0, 600));
                $duration = random_int(240, 1800);
                $ayahs = random_int(3, 10);

                $rows[] = [
                    'user_id' => $userId,
                    'plan_id' => $planId,
                    'type' => ['memorize', 'recite', 'review', 'listen'][random_int(0, 3)],
                    'status' => random_int(1, 100) <= 90 ? 'completed' : 'abandoned',
                    'started_at' => $started,
                    'ended_at' => $started->copy()->addSeconds($duration),
                    'duration_seconds' => $duration,
                    'ayahs_count' => $ayahs,
                    'perfect_count' => random_int(0, $ayahs),
                    'mistakes_count' => random_int(0, 2),
                    'created_at' => $started,
                    'updated_at' => $started,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sessions')->insert($chunk);
        }
    }

    /**
     * @param  array<int, int>  $planIds  user_id => plan_id
     */
    private function insertReviews(array $planIds): void
    {
        $planSurahs = DB::table('memorization_plans')
            ->whereIn('id', array_values($planIds))
            ->pluck('target_surah_id', 'user_id')
            ->all();

        $ayahsBySurah = DB::table('ayahs')
            ->whereIn('surah_id', array_values(array_unique(array_filter($planSurahs))))
            ->get(['id', 'surah_id'])
            ->groupBy('surah_id');

        $intervals = [1, 3, 7, 15];
        $rows = [];

        foreach ($planSurahs as $userId => $surahId) {
            $ayahPool = $ayahsBySurah[$surahId] ?? collect();

            if ($ayahPool->isEmpty()) {
                continue;
            }

            for ($i = 0; $i < 15; $i++) {
                $offset = random_int(1, 100) <= 60
                    ? random_int(-10, 0)
                    : random_int(1, 10);

                $rows[] = [
                    'user_id' => $userId,
                    'ayah_id' => $ayahPool->random()->id,
                    'source_session_id' => null,
                    'source_plan_item_id' => null,
                    'due_date' => now()->addDays($offset)->toDateString(),
                    'interval_days' => $intervals[random_int(0, 3)],
                    'ease_factor' => 2.5,
                    'repetitions' => random_int(0, 3),
                    'last_reviewed_at' => $offset <= 0 ? now()->subDays(random_int(1, 8)) : null,
                    'last_rating' => $offset <= 0 ? random_int(3, 5) : null,
                    'status' => 'due',
                    'created_at' => now()->subDays(15),
                    'updated_at' => now(),
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('review_queue')->insert($chunk);
        }
    }

    private function insertAchievements(array $accounts, array $ids): void
    {
        $rows = [];

        foreach ($accounts as $account) {
            if ($account['type'] !== 'adult') {
                continue;
            }

            foreach ([['streak', 'أسبوع كامل', 'واصلت التسميع سبعة أيام متتالية'], ['milestone', 'أول سورة', 'أكملت حفظ أول سورة']] as $index => [$type, $title, $description]) {
                $rows[] = [
                    'user_id' => $ids[$account['email']],
                    'type' => $type,
                    'badge_key' => $type.'_'.($index + 1),
                    'title' => $title,
                    'description' => $description,
                    'icon' => $index === 0 ? '🔥' : '🏅',
                    'points_awarded' => 20,
                    'earned_at' => now()->subDays(random_int(1, 20)),
                    'created_at' => now()->subDays(20),
                    'updated_at' => now(),
                ];
            }
        }

        foreach (array_chunk($rows, 400) as $chunk) {
            DB::table('achievements')->insert($chunk);
        }
    }

    private function insertParentChildLinks(array $pairs, array $ids): void
    {
        $rows = [];

        foreach ($pairs as [$parentEmail, $childEmail]) {
            $rows[] = [
                'parent_id' => $ids[$parentEmail],
                'child_id' => $ids[$childEmail],
                'status' => 'active',
                'approved_at' => now()->subDays(10),
                'relationship' => 'parent',
                'created_at' => now()->subDays(10),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table('parent_child')->insert($chunk);
        }
    }

    /**
     * @return array<int, int>
     */
    private function planIds(): array
    {
        return DB::table('memorization_plans')
            ->where('name', 'like', 'خطة تحميل %')
            ->pluck('id')
            ->all();
    }

    private function cleanup(): int
    {
        $userIds = DB::table('users')
            ->where('email', 'like', self::EMAIL_PREFIX.'%')
            ->pluck('id')
            ->all();

        if ($userIds === []) {
            return 0;
        }

        foreach (array_chunk($userIds, 500) as $chunk) {
            $sessionIds = DB::table('sessions')->whereIn('user_id', $chunk)->pluck('id')->all();
            $planIds = DB::table('memorization_plans')->whereIn('user_id', $chunk)->pluck('id')->all();

            if ($sessionIds !== []) {
                DB::table('session_ayahs')->whereIn('session_id', $sessionIds)->delete();
            }

            if ($planIds !== []) {
                DB::table('plan_items')->whereIn('plan_id', $planIds)->delete();
            }

            DB::table('review_queue')->whereIn('user_id', $chunk)->delete();
            DB::table('sessions')->whereIn('user_id', $chunk)->delete();
            DB::table('achievements')->whereIn('user_id', $chunk)->delete();
            DB::table('saved_ayahs')->whereIn('user_id', $chunk)->delete();
            DB::table('parent_child')->whereIn('parent_id', $chunk)->orWhereIn('child_id', $chunk)->delete();
            DB::table('memorization_plans')->whereIn('user_id', $chunk)->delete();
            DB::table('adult_profiles')->whereIn('user_id', $chunk)->delete();
            DB::table('child_profiles')->whereIn('user_id', $chunk)->delete();
            DB::table('parent_profiles')->whereIn('user_id', $chunk)->delete();
            DB::table('model_has_roles')->where('model_type', 'App\\Models\\User')->whereIn('model_id', $chunk)->delete();
            DB::table('users')->whereIn('id', $chunk)->delete();
        }

        return count($userIds);
    }
}
