<?php

namespace App\Http\Controllers\Adult;

use App\Http\Controllers\Controller;
use App\Models\ReviewQueue;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Active plan
        $activePlan = $user->memorizationPlans()
            ->where('status', 'active')
            ->with('items')
            ->first();

        // Today's progress — نطاق زمني يستخدم فهرس started_at، بخلاف whereDate
        $todaySessions = $user->sessions()
            ->whereBetween('started_at', [today()->startOfDay(), today()->endOfDay()])
            ->completed()
            ->get();

        $todayAyahs = $todaySessions->sum('ayahs_count');
        $todayDuration = $todaySessions->sum('duration_seconds');

        // This week stats
        $weekStart = Carbon::now()->startOfWeek();
        $weekSessions = $user->sessions()
            ->where('started_at', '>=', $weekStart)
            ->completed()
            ->get();

        $weekAyahs = $weekSessions->sum('ayahs_count');
        $weekDuration = $weekSessions->sum('duration_seconds');
        $weekDaysActive = $weekSessions->groupBy(fn ($s) => $s->started_at->format('Y-m-d'))->count();

        // Streak
        $adultProfile = $user->adultProfile;
        $currentStreak = $adultProfile?->current_streak ?? 0;
        $longestStreak = $adultProfile?->longest_streak ?? 0;

        // Review queue
        $dueReviews = ReviewQueue::where('user_id', $user->id)
            ->due()
            ->with('ayah.surah')
            ->limit(10)
            ->get();

        $overdueCount = ReviewQueue::where('user_id', $user->id)
            ->overdue()
            ->count();

        // Next plan item
        $nextItem = $activePlan?->getNextItem();

        // Recent achievements
        $recentAchievements = $user->achievements()
            ->latest('earned_at')
            ->limit(5)
            ->get();

        return view('adult.dashboard', compact(
            'activePlan',
            'nextItem',
            'todaySessions',
            'todayAyahs',
            'todayDuration',
            'weekAyahs',
            'weekDuration',
            'weekDaysActive',
            'currentStreak',
            'longestStreak',
            'dueReviews',
            'overdueCount',
            'recentAchievements'
        ));
    }
}
