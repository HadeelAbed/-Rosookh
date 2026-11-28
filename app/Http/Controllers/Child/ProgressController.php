<?php

namespace App\Http\Controllers\Child;

use App\Http\Controllers\Controller;
use App\Models\PlanItem;
use App\Models\ReviewQueue;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProgressController extends Controller
{
    public function index(): View
    {
        $child = Auth::user();
        $profile = $child->childProfile;

        $plan = $child->memorizationPlans()
            ->where('status', 'active')
            ->with('items.surah')
            ->first();

        $nextTask = $plan?->getNextItem();

        $weekSessions = $child->sessions()->completed()
            ->where('started_at', '>=', now()->startOfWeek())
            ->get();

        $todaySessions = $child->sessions()->completed()
            ->whereDate('started_at', today())
            ->orderByDesc('started_at')
            ->get();

        $doneToday = PlanItem::whereHas('plan', fn ($query) => $query->where('user_id', $child->id))
            ->where('status', 'done')
            ->whereDate('completed_at', today())
            ->with('surah')
            ->orderByDesc('completed_at')
            ->get();

        $savedAyahs = PlanItem::whereHas('plan', fn ($query) => $query->where('user_id', $child->id))
            ->where('status', 'done')
            ->with('surah')
            ->get()
            ->groupBy('surah_id')
            ->map(fn ($items) => [
                'surah' => $items->first()->surah?->name_ar ?? '—',
                'ayahs' => (int) $items->sum('ayahs_count'),
                'items' => $items->count(),
            ])
            ->sortByDesc('ayahs')
            ->values();

        $todayActivity = $todaySessions
            ->filter(fn ($session) => in_array($session->metadata['activity'] ?? null, ['listen', 'read'], true))
            ->map(function ($session) {
                $item = PlanItem::with('surah')->find($session->metadata['plan_item_id'] ?? null);

                return $item ? [
                    'type' => $session->metadata['activity'],
                    'surah' => $item->surah?->name_ar ?? '—',
                    'range' => $item->ayah_start.'–'.$item->ayah_end,
                    'ayahs' => $session->ayahs_count,
                ] : null;
            })
            ->filter()
            ->values();

        $listenedToday = (int) $todayActivity->where('type', 'listen')->sum('ayahs');
        $readToday = (int) $todayActivity->where('type', 'read')->sum('ayahs');

        return view('child.progress.index', [
            'profile' => $profile,
            'levelName' => $profile?->getLevelName() ?? 'بذرة 🌱',
            'levelProgress' => round($profile?->getNextLevelProgress() ?? 0),
            'totalStars' => $profile?->total_stars ?? 0,
            'plan' => $plan,
            'planProgress' => $plan?->getProgressPercent() ?? 0,
            'nextTask' => $nextTask,
            'weekSessions' => $weekSessions,
            'todaySessions' => $todaySessions,
            'todayActivity' => $todayActivity,
            'doneToday' => $doneToday,
            'savedAyahs' => $savedAyahs,
            'listenedToday' => $listenedToday,
            'readToday' => $readToday,
            'completedAyahs' => (int) $savedAyahs->sum('ayahs'),
            'dueReviews' => ReviewQueue::where('user_id', $child->id)->due()->count(),
        ]);
    }
}
