<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\MemorizationPlan;
use App\Models\ReviewQueue;
use App\Models\Session;
use App\Models\User;

class AchievementService
{
    /**
     * Check and award achievements for a user after a session
     */
    public function checkSessionAchievements(User $user, Session $session): array
    {
        $awarded = [];

        // First session ever
        if ($user->sessions()->completed()->count() === 1) {
            $awarded[] = $this->award($user, 'first_session');
        }

        // Perfect recite
        if ($session->isPerfect()) {
            $awarded[] = $this->award($user, 'perfect_recite', [
                'session_id' => $session->id,
                'surah' => $session->plan?->targetSurah?->name_ar,
            ]);
        }

        // Plan completion
        if ($session->plan_id) {
            $plan = $session->plan;
            if ($plan && $plan->isCompleted()) {
                $awarded[] = $this->award($user, 'first_surah', [
                    'plan_id' => $plan->id,
                    'surah_id' => $plan->target_surah_id,
                ]);
            }
        }

        // Streak achievements
        $this->checkStreakAchievements($user);

        // Listening milestones
        if ($session->type === 'listen') {
            $totalListened = $user->sessions()->where('type', 'listen')->completed()->sum('ayahs_count');
            if ($totalListened >= 100) {
                $awarded[] = $this->award($user, 'listener', [
                    'total_ayahs' => $totalListened,
                ]);
            }
        }

        return array_filter($awarded);
    }

    /**
     * Check streak-based achievements
     */
    public function checkStreakAchievements(User $user): void
    {
        if ($user->isChild()) {
            $profile = $user->childProfile;
            if (! $profile) {
                return;
            }
            $streak = $profile->current_streak;
        } else {
            $profile = $user->adultProfile;
            if (! $profile) {
                return;
            }
            $streak = $profile->current_streak;
        }

        if ($streak === 7) {
            $this->award($user, 'week_streak');
        }
        if ($streak === 30) {
            $this->award($user, 'month_streak');
        }
    }

    /**
     * Check review achievements
     */
    public function checkReviewAchievements(User $user): void
    {
        $reviewCount = ReviewQueue::where('user_id', $user->id)
            ->where('status', 'completed')
            ->count();

        if ($reviewCount === 50) {
            $this->award($user, 'review_master', [
                'review_count' => $reviewCount,
            ]);
        }
    }

    /**
     * Check completion achievements (surah, juz)
     */
    public function checkCompletionAchievements(User $user, MemorizationPlan $plan): void
    {
        if (! $plan->isCompleted()) {
            return;
        }

        // Check if it's a juz completion
        if ($plan->type === 'juz') {
            // Could add juz-specific badge
        }

        // First surah already handled in session achievements
    }

    /**
     * Award an achievement if not already earned recently
     */
    public function award(User $user, string $badgeKey, array $metadata = []): ?Achievement
    {
        // Check both adult and child badge configs
        $config = config("gamification.badges.{$badgeKey}")
            ?? config("gamification.child_badges.{$badgeKey}");

        if (! $config) {
            return null;
        }

        // Prevent duplicate awards within 24 hours
        $recent = Achievement::where('user_id', $user->id)
            ->where('badge_key', $badgeKey)
            ->where('earned_at', '>=', now()->subDay())
            ->exists();

        if ($recent) {
            return null;
        }

        return Achievement::create([
            'user_id' => $user->id,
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
     * Get user's achievement summary
     */
    public function getUserSummary(User $user): array
    {
        $achievements = $user->achievements()->latest('earned_at')->get();

        $byType = $achievements->groupBy('type')->map->count()->toArray();
        $totalPoints = $achievements->sum('points_awarded');
        $recentCount = $achievements->where('earned_at', '>=', now()->subDays(30))->count();

        return [
            'total' => $achievements->count(),
            'total_points' => $totalPoints,
            'recent_30_days' => $recentCount,
            'by_type' => $byType,
            'latest' => $achievements->take(5)->map(fn ($a) => [
                'title' => $a->title,
                'icon' => $a->icon,
                'points' => $a->points_awarded,
                'earned_at' => $a->earned_at->diffForHumans(),
            ]),
        ];
    }

    /**
     * Get available badges for user (earned vs available)
     */
    public function getAvailableBadges(User $user): array
    {
        $earnedKeys = $user->achievements()->pluck('badge_key')->toArray();
        $allBadges = array_merge(
            config('gamification.badges', []),
            config('gamification.child_badges', [])
        );

        $result = [];
        foreach ($allBadges as $key => $config) {
            $result[] = [
                'key' => $key,
                'name' => $config['name'],
                'description' => $config['description'],
                'icon' => $config['icon'],
                'category' => $config['category'] ?? 'general',
                'points' => $config['points'] ?? 0,
                'earned' => in_array($key, $earnedKeys),
                'sticker' => $config['sticker'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * Award child-specific achievement
     */
    public function awardChildAchievement(User $user, string $badgeKey, array $metadata = []): ?Achievement
    {
        if (! $user->isChild()) {
            return null;
        }

        return $this->award($user, $badgeKey, $metadata);
    }

    /**
     * Check and award child task completion achievements
     */
    public function checkChildTaskAchievements(User $user, int $tasksCompletedToday): void
    {
        if (! $user->isChild()) {
            return;
        }

        $profile = $user->childProfile;
        if (! $profile) {
            return;
        }

        // Perfect day - all tasks completed
        if ($tasksCompletedToday >= 3) { // Assuming 3 tasks per day
            $this->award($user, 'perfect_day', [
                'tasks_count' => $tasksCompletedToday,
            ]);
        }

        // Week hero - 7 days streak
        if ($profile->current_streak >= 7) {
            $this->award($user, 'week_hero', [
                'streak' => $profile->current_streak,
            ]);
        }
    }

    /**
     * Manually award achievement (for admin)
     */
    public function manualAward(User $user, string $badgeKey, array $metadata = []): ?Achievement
    {
        return $this->award($user, $badgeKey, array_merge($metadata, ['manual' => true]));
    }

    /**
     * Revoke achievement (for admin)
     */
    public function revokeAchievement(Achievement $achievement): bool
    {
        return $achievement->delete();
    }
}
