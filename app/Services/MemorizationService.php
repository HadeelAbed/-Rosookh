<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\Ayah;
use App\Models\ChildProfile;
use App\Models\MemorizationPlan;
use App\Models\PlanItem;
use App\Models\ReviewQueue;
use App\Models\Session;
use App\Models\SessionAyah;
use App\Models\Surah;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MemorizationService
{
    /**
     * Create a new memorization plan with items
     */
    public function createPlan(User $user, array $data): MemorizationPlan
    {
        return DB::transaction(function () use ($user, $data) {
            $plan = MemorizationPlan::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'type' => $data['type'],
                'target_surah_id' => $data['target_surah_id'] ?? null,
                'target_juz' => $data['target_juz'] ?? null,
                'start_page' => $data['start_page'] ?? null,
                'end_page' => $data['end_page'] ?? null,
                'start_ayah_id' => $data['start_ayah_id'] ?? null,
                'end_ayah_id' => $data['end_ayah_id'] ?? null,
                'daily_target_ayahs' => $data['daily_target_ayahs'] ?? 3,
                'weekly_target_sessions' => $data['weekly_target_sessions'] ?? 5,
                'start_date' => $data['start_date'] ?? now()->toDateString(),
                'target_end_date' => $data['target_end_date'] ?? null,
                'status' => 'active',
                'settings' => $data['settings'] ?? [],
            ]);

            $this->generatePlanItems($plan);

            return $plan->load('items');
        });
    }

    /**
     * إنشاء خطة جاهزة (قصار السور، جزء عمّ...) لطفل أو مستخدم
     */
    public function createReadyPlan(User $user, string $key, array $ready): MemorizationPlan
    {
        return DB::transaction(function () use ($user, $key, $ready) {
            $daily = max(1, (int) ($ready['daily_ayahs'] ?? 3));

            $plan = MemorizationPlan::create([
                'user_id' => $user->id,
                'name' => $ready['name'],
                'description' => $ready['description'] ?? null,
                'type' => 'custom',
                'daily_target_ayahs' => $daily,
                'weekly_target_sessions' => 5,
                'start_date' => now()->toDateString(),
                'status' => 'active',
                'settings' => ['ready_plan' => $key],
            ]);

            $order = 0;
            $day = 0;

            foreach ($ready['surahs'] as $number) {
                $surah = Surah::where('number', $number)->first();
                if (! $surah || ! $surah->ayah_count) {
                    continue;
                }

                for ($start = 1; $start <= $surah->ayah_count; $start += $daily) {
                    $end = min($start + $daily - 1, $surah->ayah_count);

                    PlanItem::create([
                        'plan_id' => $plan->id,
                        'surah_id' => $surah->id,
                        'ayah_start' => $start,
                        'ayah_end' => $end,
                        'ayahs_count' => $end - $start + 1,
                        'target_date' => now()->startOfDay()->addDays($day),
                        'order_index' => ++$order,
                        'status' => 'pending',
                    ]);

                    $day++;
                }
            }

            $plan->update([
                'target_end_date' => now()->startOfDay()->addDays(max(0, $day - 1)),
            ]);

            return $plan->load('items.surah');
        });
    }

    /**
     * Generate plan items based on plan type
     */
    protected function generatePlanItems(MemorizationPlan $plan): void
    {
        $items = [];

        switch ($plan->type) {
            case 'surah':
                $items = $this->generateSurahItems($plan);
                break;
            case 'juz':
                $items = $this->generateJuzItems($plan);
                break;
            case 'page_range':
                $items = $this->generatePageRangeItems($plan);
                break;
            case 'custom':
                $items = $this->generateCustomItems($plan);
                break;
        }

        foreach ($items as $index => $item) {
            PlanItem::create(array_merge($item, [
                'plan_id' => $plan->id,
                'order_index' => $index + 1,
            ]));
        }
    }

    protected function generateSurahItems(MemorizationPlan $plan): array
    {
        if (! $plan->target_surah_id) {
            return [];
        }

        $surah = Surah::find($plan->target_surah_id);
        if (! $surah) {
            return [];
        }

        $ayahsPerDay = $plan->daily_target_ayahs;
        $totalAyahs = $surah->ayah_count;
        $items = [];

        for ($start = 1; $start <= $totalAyahs; $start += $ayahsPerDay) {
            $end = min($start + $ayahsPerDay - 1, $totalAyahs);
            $items[] = [
                'surah_id' => $surah->id,
                'ayah_start' => $start,
                'ayah_end' => $end,
                'ayahs_count' => $end - $start + 1,
                'target_date' => $plan->start_date->copy()->addDays(count($items)),
                'status' => 'pending',
            ];
        }

        return $items;
    }

    protected function generateJuzItems(MemorizationPlan $plan): array
    {
        if (! $plan->target_juz) {
            return [];
        }

        $juz = $plan->target_juz;
        $ayahsPerDay = $plan->daily_target_ayahs;
        $items = [];

        // Get all surahs in this juz
        $surahs = Surah::inJuz($juz)->orderBy('number')->get();

        foreach ($surahs as $surah) {
            $startInSurah = $surah->juz_start === $juz ? 1 : $surah->ayah_count; // Simplified
            $endInSurah = $surah->juz_end === $juz ? $surah->ayah_count : 1;

            // More accurate: get ayahs for this juz
            $juzAyahs = Ayah::inJuz($juz)
                ->where('surah_id', $surah->id)
                ->orderBy('number_in_surah')
                ->get();

            $totalInSurah = $juzAyahs->count();
            if ($totalInSurah === 0) {
                continue;
            }

            for ($i = 0; $i < $totalInSurah; $i += $ayahsPerDay) {
                $chunk = $juzAyahs->slice($i, $ayahsPerDay);
                $items[] = [
                    'surah_id' => $surah->id,
                    'ayah_start' => $chunk->first()->number_in_surah,
                    'ayah_end' => $chunk->last()->number_in_surah,
                    'ayahs_count' => $chunk->count(),
                    'target_date' => $plan->start_date->copy()->addDays(count($items)),
                    'status' => 'pending',
                ];
            }
        }

        return $items;
    }

    protected function generatePageRangeItems(MemorizationPlan $plan): array
    {
        if (! $plan->start_page || ! $plan->end_page) {
            return [];
        }

        $ayahs = Ayah::whereBetween('page_number', [$plan->start_page, $plan->end_page])
            ->orderBy('number_in_quran')
            ->get();

        $offset = 0;

        return $this->chunkAyahsIntoDailyItems($ayahs, (int) $plan->daily_target_ayahs, $plan, $offset);
    }

    /**
     * تقسيم آيات مرتّبة إلى مهام يومية، بلا ما تعبر المهمة حدود سورة.
     *
     * @param  Collection<int, Ayah>  $ayahs
     */
    protected function chunkAyahsIntoDailyItems(Collection $ayahs, int $ayahsPerDay, MemorizationPlan $plan, int &$offset): array
    {
        $ayahsPerDay = max(1, $ayahsPerDay);
        $items = [];
        $chunk = collect();

        foreach ($ayahs as $ayah) {
            $last = $chunk->last();

            if ($last && ($chunk->count() >= $ayahsPerDay || $last->surah_id !== $ayah->surah_id)) {
                $items[] = $this->dailyItemFrom($chunk, $plan, $offset++);
                $chunk = collect();
            }

            $chunk->push($ayah);
        }

        if ($chunk->isNotEmpty()) {
            $items[] = $this->dailyItemFrom($chunk, $plan, $offset++);
        }

        return $items;
    }

    /**
     * @param  Collection<int, Ayah>  $chunk
     */
    protected function dailyItemFrom(Collection $chunk, MemorizationPlan $plan, int $offset): array
    {
        return [
            'surah_id' => $chunk->first()->surah_id,
            'ayah_start' => $chunk->first()->number_in_surah,
            'ayah_end' => $chunk->last()->number_in_surah,
            'ayahs_count' => $chunk->count(),
            'target_date' => $plan->start_date->copy()->addDays($offset),
            'status' => 'pending',
        ];
    }

    protected function generateCustomItems(MemorizationPlan $plan): array
    {
        if (! $plan->start_ayah_id || ! $plan->end_ayah_id) {
            return [];
        }

        $startAyah = Ayah::find($plan->start_ayah_id);
        $endAyah = Ayah::find($plan->end_ayah_id);

        if (! $startAyah || ! $endAyah) {
            return [];
        }
        if ($startAyah->number_in_quran > $endAyah->number_in_quran) {
            return [];
        }

        $ayahsPerDay = $plan->daily_target_ayahs;
        $items = [];

        $range = Ayah::whereBetween('number_in_quran', [$startAyah->number_in_quran, $endAyah->number_in_quran])
            ->orderBy('number_in_quran')
            ->get();

        $offset = 0;

        return $this->chunkAyahsIntoDailyItems($range, (int) $ayahsPerDay, $plan, $offset);
    }

    /**
     * Start a new memorization session
     */
    public function startSession(User $user, array $data): Session
    {
        $session = Session::create([
            'user_id' => $user->id,
            'plan_id' => $data['plan_id'] ?? null,
            'type' => $data['type'] ?? 'memorize',
            'status' => 'in_progress',
            'started_at' => now(),
            'metadata' => $data['metadata'] ?? [],
        ]);

        // If plan_id provided, mark next item as in_progress
        if ($data['plan_id']) {
            $plan = MemorizationPlan::find($data['plan_id']);
            $nextItem = $plan?->getNextItem();
            if ($nextItem) {
                $nextItem->markInProgress();
            }
        }

        return $session;
    }

    /**
     * Complete a session with results
     */
    public function completeSession(Session $session, array $ayahResults): Session
    {
        return DB::transaction(function () use ($session, $ayahResults) {
            $perfectCount = 0;
            $mistakesCount = 0;

            foreach ($ayahResults as $result) {
                $sessionAyah = SessionAyah::create([
                    'session_id' => $session->id,
                    'ayah_id' => $result['ayah_id'],
                    'status' => $result['is_perfect'] ? 'memorized' : 'needs_review',
                    'attempts' => $result['attempts'] ?? 1,
                    'is_perfect' => $result['is_perfect'] ?? false,
                    'audio_path' => $result['audio_path'] ?? null,
                    'notes' => $result['notes'] ?? null,
                ]);

                if ($result['is_perfect']) {
                    $perfectCount++;

                    // المتقنة تدخل دورة المراجعة غداً حتى لا تنسى
                    $this->scheduleReview($session->user_id, $result['ayah_id'], $session->id, null, 1);
                } else {
                    $mistakesCount++;

                    // Schedule review
                    $this->scheduleReview($session->user_id, $result['ayah_id'], $session->id, null, 0);
                }
            }

            $session->update([
                'status' => 'completed',
                'ended_at' => now(),
                'duration_seconds' => $session->started_at->diffInSeconds(now()),
                'ayahs_count' => count($ayahResults),
                'perfect_count' => $perfectCount,
                'mistakes_count' => $mistakesCount,
            ]);

            // Update plan item if linked
            if ($session->plan_id) {
                $plan = MemorizationPlan::find($session->plan_id);
                $currentItem = $plan?->getNextItem();
                if ($currentItem && $mistakesCount === 0) {
                    $currentItem->markDone($session->id);
                } elseif ($currentItem) {
                    $currentItem->markNeedsReview();
                }

                // Check if plan completed
                if ($plan && $plan->items()->where('status', '!=', 'done')->count() === 0) {
                    $plan->markCompleted();
                    $this->awardAchievement($session->user_id, 'surah_completed', [
                        'plan_id' => $plan->id,
                        'surah_id' => $plan->target_surah_id,
                    ]);
                }
            }

            // Award streak achievements
            $this->checkStreakAchievements($session->user_id);

            return $session->fresh();
        });
    }

    /**
     * تأخير المراجعة الموحّد لكل مسارات التسميع (الكبير والطفل).
     * المتقنة ٣ أيام، الجيدة يوماً، والمتعثرة تبقى مستحقة اليوم.
     */
    public function reviewDelayForRating(string $rating): int
    {
        return match ($rating) {
            'perfect' => 3,
            'good' => 1,
            default => 0,
        };
    }

    /**
     * Schedule a review for an ayah
     */
    public function scheduleReview(int $userId, int $ayahId, ?int $sourceSessionId = null, ?int $sourcePlanItemId = null, int $dueInDays = 1, ?int $intervalDays = null): ReviewQueue
    {
        $dueDate = now()->addDays(max(0, $dueInDays))->toDateString();
        $interval = max(1, $intervalDays ?? $dueInDays);

        // Check if already in queue
        $existing = ReviewQueue::where('user_id', $userId)
            ->where('ayah_id', $ayahId)
            ->where('status', '!=', 'completed')
            ->first();

        if ($existing) {
            // إعادة التسميع لا تؤجّل مراجعة قائمة — نقدّم الموعد فقط إذا صار أقرب
            if ($existing->due_date->toDateString() > $dueDate) {
                $existing->update([
                    'due_date' => $dueDate,
                    'interval_days' => $interval,
                ]);
            }

            return $existing;
        }

        return ReviewQueue::create([
            'user_id' => $userId,
            'ayah_id' => $ayahId,
            'source_session_id' => $sourceSessionId,
            'source_plan_item_id' => $sourcePlanItemId,
            'due_date' => $dueDate,
            'interval_days' => $interval,
            'ease_factor' => 2.5,
            'repetitions' => 0,
            'status' => 'due',
        ]);
    }

    /**
     * Complete a review
     */
    public function completeReview(ReviewQueue $review, int $rating): ReviewQueue
    {
        // Rating: 0-5 (SM-2 style)
        // 0-2 = Again, 3 = Hard, 4 = Good, 5 = Easy
        $review->markReviewed($rating);

        // Award points for review
        $this->awardPoints($review->user_id, 'review_completed', [
            'review_id' => $review->id,
            'rating' => $rating,
        ]);

        return $review->fresh();
    }

    /**
     * Get due reviews for user
     */
    public function getDueReviews(User $user, int $limit = 20): Collection
    {
        return ReviewQueue::where('user_id', $user->id)
            ->due()
            ->with('ayah.surah')
            ->orderBy('due_date')
            ->limit($limit)
            ->get();
    }

    /**
     * Award achievement
     */
    public function awardAchievement(int $userId, string $badgeKey, array $metadata = []): ?Achievement
    {
        $config = config("gamification.badges.{$badgeKey}") ?? config("gamification.child_badges.{$badgeKey}");

        if (! $config) {
            return null;
        }

        // Check if already earned recently (prevent duplicates)
        $recent = Achievement::where('user_id', $userId)
            ->where('badge_key', $badgeKey)
            ->where('earned_at', '>=', now()->subDay())
            ->exists();

        if ($recent) {
            return null;
        }

        return Achievement::create([
            'user_id' => $userId,
            'type' => $config['category'] ?? 'milestone',
            'badge_key' => $badgeKey,
            'title' => $config['name'],
            'description' => $config['description'],
            'icon' => $config['icon'],
            'points_awarded' => $config['points'] ?? 0,
            'metadata' => $metadata,
            'earned_at' => now(),
        ]);
    }

    /**
     * Award points and check level up
     */
    public function awardPoints(int $userId, string $action, array $metadata = []): int
    {
        $pointsConfig = config("gamification.points.{$action}") ?? config("gamification.child_points.{$action}") ?? 0;

        if ($pointsConfig === 0) {
            return 0;
        }

        $user = User::find($userId);
        if (! $user) {
            return 0;
        }

        // Add to child profile or adult profile
        if ($user->isChild()) {
            $profile = $user->childProfile;
            if ($profile) {
                $newTotal = $profile->total_points + $pointsConfig;
                $profile->update([
                    'total_points' => $newTotal,
                    'total_stars' => $profile->total_stars + ($action === 'task_completed' ? 1 : 0),
                ]);

                // Check level up
                $this->checkLevelUp($profile, $newTotal);
            }
        } else {
            $profile = $user->adultProfile;
            if ($profile) {
                // Adult points tracked differently (sessions, ayahs)
            }
        }

        return $pointsConfig;
    }

    /**
     * Check and handle level up
     */
    protected function checkLevelUp(ChildProfile $profile, int $newTotalPoints): void
    {
        $levels = config('gamification.child_levels', []);
        $currentLevel = $profile->current_level;

        foreach ($levels as $level => $minPoints) {
            if ($newTotalPoints >= $minPoints && $level > $currentLevel) {
                $profile->update(['current_level' => $level]);
                $this->awardAchievement($profile->user_id, "level_{$level}", [
                    'level' => $level,
                    'points' => $newTotalPoints,
                ]);
            }
        }
    }

    /**
     * Check streak achievements
     */
    protected function checkStreakAchievements(int $userId): void
    {
        $user = User::find($userId);
        if (! $user) {
            return;
        }

        if ($user->isChild()) {
            $profile = $user->childProfile;
            $streak = $profile?->current_streak ?? 0;

            if ($streak === 7) {
                $this->awardAchievement($userId, 'week_streak');
            }
            if ($streak === 30) {
                $this->awardAchievement($userId, 'month_streak');
            }
        } else {
            $profile = $user->adultProfile;
            $streak = $profile?->current_streak ?? 0;

            if ($streak === 7) {
                $this->awardAchievement($userId, 'week_streak');
            }
            if ($streak === 30) {
                $this->awardAchievement($userId, 'month_streak');
            }
        }
    }

    /**
     * Update user streak
     */
    public function updateStreak(User $user, int $ayahsCount = 0): void
    {
        if ($user->isChild()) {
            $profile = $user->childProfile;
            if (! $profile) {
                return;
            }

            $lastActivity = $profile->last_activity_at?->toDateString();
            $today = now()->toDateString();
            $yesterday = now()->subDay()->toDateString();

            if ($lastActivity === $today) {
                return;
            } // Already counted today

            if ($lastActivity === $yesterday) {
                $profile->increment('current_streak');
            } else {
                $profile->update(['current_streak' => 1]);
            }

            if ($profile->current_streak > $profile->longest_streak) {
                $profile->update(['longest_streak' => $profile->current_streak]);
            }

            $profile->update(['last_activity_at' => now()]);
        } else {
            $profile = $user->adultProfile;
            if (! $profile) {
                return;
            }

            // نعتمد على آخر جلسة مسجّلة في الملف لا على الجلسة الحالية،
            // حتى تُحتسب السلسلة مرة واحدة في اليوم وتتزايد في اليوم التالي.
            $today = now()->toDateString();
            $yesterday = now()->subDay()->toDateString();
            $lastActivity = $profile->last_session_at?->toDateString();

            if ($lastActivity !== $today) {
                if ($lastActivity === $yesterday) {
                    $profile->increment('current_streak');
                } else {
                    $profile->update(['current_streak' => 1]);
                }

                $profile->refresh();

                if ($profile->current_streak > $profile->longest_streak) {
                    $profile->update(['longest_streak' => $profile->current_streak]);
                }
            }

            $profile->update([
                'last_session_at' => now(),
                'total_sessions' => $profile->total_sessions + 1,
                'total_ayahs_memorized' => $profile->total_ayahs_memorized + $ayahsCount,
            ]);
        }
    }
}
