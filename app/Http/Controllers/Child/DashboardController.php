<?php

namespace App\Http\Controllers\Child;

use App\Http\Controllers\Controller;
use App\Models\Encouragement;
use App\Models\PlanItem;
use App\Models\ReviewQueue;
use App\Models\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $childProfile = $user->childProfile;

        // Current task (simplified for MVP - first incomplete plan item)
        // In a real implementation, this would be a dedicated Task model
        $currentTask = null;
        $activePlan = $user->memorizationPlans()
            ->where('status', 'active')
            ->with('items')
            ->first();

        if ($activePlan) {
            $currentTask = $activePlan->getNextItem();
        }

        $planProgress = $activePlan?->getProgressPercent() ?? 0;

        // عدد المهام التي أنجزها الطفل في كل خططه (لتمييز «أكملت كل الخطط» عن «لا خطة»)
        $doneItems = PlanItem::whereHas('plan', fn ($query) => $query->where('user_id', $user->id))
            ->where('status', 'done')
            ->count();

        // مهام أنجزها اليوم (لعرض «شو أنجز»)
        $todayCompleted = PlanItem::whereHas('plan', fn ($query) => $query->where('user_id', $user->id))
            ->where('status', 'done')
            ->whereDate('completed_at', today())
            ->with('surah')
            ->orderByDesc('completed_at')
            ->get();

        // استماع/قراءة سُجّلت اليوم (حتى لو لم يُكمل المهمة)
        $activitySessions = $user->sessions()
            ->whereBetween('started_at', [today()->startOfDay(), today()->endOfDay()])
            ->whereIn('type', ['listen', 'memorize'])
            ->completed()
            ->latest('started_at')
            ->get();

        // جلب المهام باستعلام واحد بدل استعلام لكل جلسة
        $activityItems = PlanItem::with('surah')
            ->whereIn('id', $activitySessions->pluck('metadata.plan_item_id')->filter()->unique()->all())
            ->get()
            ->keyBy('id');

        $todayActivity = $activitySessions
            ->map(function ($session) use ($activityItems) {
                $activity = $session->metadata['activity'] ?? null;
                if (! in_array($activity, ['listen', 'read'], true)) {
                    return null;
                }

                $item = $activityItems->get($session->metadata['plan_item_id'] ?? null);

                return $item ? [
                    'type' => $activity,
                    'surah' => $item->surah?->name_ar ?? '—',
                    'range' => $item->ayah_start.'–'.$item->ayah_end,
                    'ayahs' => $session->ayahs_count,
                ] : null;
            })
            ->filter()
            ->values();

        // Today's progress
        $todaySessions = $user->sessions()
            ->whereBetween('started_at', [today()->startOfDay(), today()->endOfDay()])
            ->completed()
            ->get();

        $todayStars = $todaySessions->count() * 2; // 2 stars per session
        $totalStars = $childProfile?->total_stars ?? 0;

        // Level progress
        $currentLevel = $childProfile?->current_level ?? 1;
        $levelProgress = $childProfile?->getNextLevelProgress() ?? 0;
        $levelName = $childProfile?->getLevelName() ?? 'بذرة 🌱';

        // Streak
        $currentStreak = $childProfile?->current_streak ?? 0;

        // آيات مستحقة للمراجعة اليوم
        $dueReviews = ReviewQueue::where('user_id', $user->id)
            ->due()
            ->count();

        // رسائل تشجيع من ولي الأمر
        $encouragements = Encouragement::where('child_id', $user->id)
            ->unread()
            ->latest()
            ->limit(3)
            ->get();

        // Recent badges
        $recentBadges = $user->achievements()
            ->whereIn('type', ['milestone', 'streak', 'completion'])
            ->latest('earned_at')
            ->limit(4)
            ->get();

        return view('child.dashboard', compact(
            'currentTask',
            'todayCompleted',
            'todayActivity',
            'activePlan',
            'planProgress',
            'doneItems',
            'todaySessions',
            'todayStars',
            'totalStars',
            'currentLevel',
            'levelProgress',
            'levelName',
            'currentStreak',
            'recentBadges',
            'encouragements',
            'dueReviews'
        ));
    }
}
