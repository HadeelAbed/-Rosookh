<?php

namespace App\Services;

use App\Models\Ayah;
use App\Models\ReviewQueue;
use App\Models\SessionAyah;
use App\Models\User;
use Illuminate\Support\Collection;

class ReviewSchedulerService
{
    // SM-2 Algorithm intervals (in days)
    protected array $intervals = [1, 3, 7, 15, 30, 60, 120, 240];

    /**
     * Initialize review for a newly memorized ayah
     */
    public function initializeReview(int $userId, int $ayahId, ?int $sourceSessionId = null, ?int $sourcePlanItemId = null): ReviewQueue
    {
        // Check if already exists and not completed
        $existing = ReviewQueue::where('user_id', $userId)
            ->where('ayah_id', $ayahId)
            ->where('status', '!=', 'completed')
            ->first();

        if ($existing) {
            // Reset to first interval
            return $existing->update([
                'due_date' => now()->addDay()->toDateString(),
                'interval_days' => 1,
                'ease_factor' => 2.5,
                'repetitions' => 0,
                'status' => 'due',
                'source_session_id' => $sourceSessionId,
                'source_plan_item_id' => $sourcePlanItemId,
            ]) ? $existing->fresh() : $existing;
        }

        return ReviewQueue::create([
            'user_id' => $userId,
            'ayah_id' => $ayahId,
            'source_session_id' => $sourceSessionId,
            'source_plan_item_id' => $sourcePlanItemId,
            'due_date' => now()->addDay()->toDateString(),
            'interval_days' => 1,
            'ease_factor' => 2.5,
            'repetitions' => 0,
            'status' => 'due',
        ]);
    }

    /**
     * Process review with SM-2 algorithm
     * Rating: 0-5 (0=Complete blackout, 1=Incorrect easy, 2=Incorrect hard, 3=Correct hard, 4=Correct easy, 5=Perfect)
     */
    public function processReview(ReviewQueue $review, int $rating): ReviewQueue
    {
        // Validate rating
        $rating = max(0, min(5, $rating));

        $intervalDays = $review->interval_days;
        $easeFactor = $review->ease_factor;
        $repetitions = $review->repetitions;

        // SM-2 Algorithm
        if ($rating >= 3) { // Correct response
            if ($repetitions === 0) {
                $intervalDays = 1;
            } elseif ($repetitions === 1) {
                $intervalDays = 6;
            } else {
                $intervalDays = round($intervalDays * $easeFactor);
            }
            $repetitions++;
        } else { // Incorrect response
            $repetitions = 0;
            $intervalDays = 1;
        }

        // Update ease factor
        // EF' = EF + (0.1 - (5 - q) * (0.08 + (5 - q) * 0.02))
        // where q is the rating (0-5)
        $easeFactor = $easeFactor + (0.1 - (5 - $rating) * (0.08 + (5 - $rating) * 0.02));
        $easeFactor = max(1.3, $easeFactor); // Minimum ease factor

        // Cap interval at maximum
        $intervalDays = min($intervalDays, 365);

        $nextDueDate = now()->addDays($intervalDays)->toDateString();

        $review->update([
            'interval_days' => $intervalDays,
            'ease_factor' => round($easeFactor, 1),
            'repetitions' => $repetitions,
            'last_reviewed_at' => now(),
            'last_rating' => $rating,
            'due_date' => $nextDueDate,
            'status' => 'due',
        ]);

        return $review->fresh();
    }

    /**
     * Simple review algorithm for MVP (non-SM-2)
     * Ratings: 1=Again, 2=Hard, 3=Good, 4=Easy
     */
    public function processReviewSimple(ReviewQueue $review, int $rating): ReviewQueue
    {
        $rating = max(1, min(4, $rating));

        $simpleIntervals = [1, 3, 7, 15, 30, 60, 120];
        $currentIndex = array_search($review->interval_days, $simpleIntervals);

        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        if ($rating === 4) { // Easy
            $nextIndex = min($currentIndex + 2, count($simpleIntervals) - 1);
        } elseif ($rating === 3) { // Good
            $nextIndex = min($currentIndex + 1, count($simpleIntervals) - 1);
        } elseif ($rating === 2) { // Hard
            $nextIndex = $currentIndex;
        } else { // Again
            $nextIndex = 0;
        }

        $nextInterval = $simpleIntervals[$nextIndex];

        $review->update([
            'interval_days' => $nextInterval,
            'repetitions' => $review->repetitions + 1,
            'last_reviewed_at' => now(),
            'last_rating' => $rating,
            'due_date' => now()->addDays($nextInterval)->toDateString(),
            'status' => 'due',
        ]);

        return $review->fresh();
    }

    /**
     * Get all due reviews for a user
     */
    public function getDueReviews(User $user, int $limit = 50): Collection
    {
        return ReviewQueue::where('user_id', $user->id)
            ->where('status', 'due')
            ->where('due_date', '<=', now()->toDateString())
            ->with(['ayah.surah'])
            ->orderBy('due_date')
            ->orderBy('interval_days') // Prioritize shorter intervals
            ->limit($limit)
            ->get();
    }

    /**
     * Get overdue reviews count
     */
    public function getOverdueCount(User $user): int
    {
        return ReviewQueue::where('user_id', $user->id)
            ->where('status', 'due')
            ->where('due_date', '<', now()->toDateString())
            ->count();
    }

    /**
     * Get due today count
     */
    public function getDueTodayCount(User $user): int
    {
        return ReviewQueue::where('user_id', $user->id)
            ->where('status', 'due')
            ->where('due_date', now()->toDateString())
            ->count();
    }

    /**
     * Get review statistics for user
     */
    public function getReviewStats(User $user): array
    {
        $total = ReviewQueue::where('user_id', $user->id)->count();
        $due = $this->getDueReviews($user)->count();
        $overdue = $this->getOverdueCount($user);
        $completed = ReviewQueue::where('user_id', $user->id)
            ->where('status', 'completed')
            ->count();

        $avgEase = ReviewQueue::where('user_id', $user->id)
            ->where('repetitions', '>', 0)
            ->avg('ease_factor');

        return [
            'total' => $total,
            'due' => $due,
            'overdue' => $overdue,
            'completed' => $completed,
            'average_ease_factor' => round($avgEase ?? 2.5, 1),
            'due_today' => $this->getDueTodayCount($user),
        ];
    }

    /**
     * Suspend a review item (user wants to pause)
     */
    public function suspendReview(ReviewQueue $review): ReviewQueue
    {
        $review->update(['status' => 'suspended']);

        return $review->fresh();
    }

    /**
     * Resume a suspended review
     */
    public function resumeReview(ReviewQueue $review): ReviewQueue
    {
        $review->update([
            'status' => 'due',
            'due_date' => now()->toDateString(),
        ]);

        return $review->fresh();
    }

    /**
     * Bulk initialize reviews for a completed session
     */
    public function initializeReviewsForSession(int $userId, int $sessionId): int
    {
        $sessionAyahs = SessionAyah::where('session_id', $sessionId)
            ->where('status', 'memorized')
            ->get();

        $count = 0;
        foreach ($sessionAyahs as $sessionAyah) {
            $this->initializeReview($userId, $sessionAyah->ayah_id, $sessionId);
            $count++;
        }

        return $count;
    }

    /**
     * Get next review for a user (for review session)
     */
    public function getNextReview(User $user): ?ReviewQueue
    {
        return ReviewQueue::where('user_id', $user->id)
            ->where('status', 'due')
            ->where('due_date', '<=', now()->toDateString())
            ->with(['ayah.surah'])
            ->orderBy('due_date')
            ->orderBy('interval_days')
            ->first();
    }

    /**
     * Mark review as completed (for simple MVP)
     */
    public function markCompleted(ReviewQueue $review): ReviewQueue
    {
        $review->update(['status' => 'completed']);

        return $review->fresh();
    }

    /**
     * Clean up old completed reviews (keep last N per ayah)
     */
    public function cleanupOldReviews(User $user, int $keepPerAyah = 5): int
    {
        $deleted = ReviewQueue::where('user_id', $user->id)
            ->where('status', 'completed')
            ->where(function ($query) use ($keepPerAyah) {
                $query->whereRaw('id NOT IN (
                    SELECT id FROM (
                        SELECT id FROM review_queue
                        WHERE user_id = ? AND status = "completed"
                        ORDER BY last_reviewed_at DESC
                        LIMIT ?
                    ) as t
                )', [$user->id, $keepPerAyah]);
            })
            ->delete();

        return $deleted;
    }

    /**
     * Get review forecast (upcoming reviews in next N days)
     */
    public function getReviewForecast(User $user, int $days = 30): array
    {
        $forecast = [];
        $startDate = now()->toDateString();
        $endDate = now()->addDays($days)->toDateString();

        $reviews = ReviewQueue::where('user_id', $user->id)
            ->where('status', 'due')
            ->whereBetween('due_date', [$startDate, $endDate])
            ->selectRaw('due_date, count(*) as count')
            ->groupBy('due_date')
            ->orderBy('due_date')
            ->get();

        foreach ($reviews as $review) {
            $forecast[$review->due_date] = $review->count;
        }

        return $forecast;
    }

    /**
     * Adjust ease factor manually (for admin or user preference)
     */
    public function adjustEaseFactor(ReviewQueue $review, float $newEaseFactor): ReviewQueue
    {
        $newEaseFactor = max(1.3, min(3.0, $newEaseFactor));
        $review->update(['ease_factor' => round($newEaseFactor, 1)]);

        return $review->fresh();
    }
}
