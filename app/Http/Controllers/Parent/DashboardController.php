<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\ReviewQueue;
use App\Models\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $parent = Auth::user();

        // Get linked children
        $children = $parent->children()
            ->wherePivot('status', 'active')
            ->with([
                'childProfile',
                'memorizationPlans' => fn ($q) => $q->where('status', 'active')->with('items'),
            ])
            ->get();

        $childIds = $children->pluck('id')->all();

        // استعلامات مجمّعة بدل استعلامات منفصلة لكل طفل
        $weekSessions = Session::whereIn('user_id', $childIds)
            ->completed()
            ->where('started_at', '>=', now()->startOfWeek())
            ->get()
            ->groupBy('user_id');

        $dueReviews = $this->countsByUser(ReviewQueue::whereIn('user_id', $childIds)->due());
        $overdueReviews = $this->countsByUser(ReviewQueue::whereIn('user_id', $childIds)->overdue());

        $childrenData = $children->map(function ($child) use ($weekSessions, $dueReviews, $overdueReviews) {
            $sessions = $weekSessions->get($child->id, collect());
            $todaySessions = $sessions->filter(fn (Session $session) => $session->started_at?->isToday());

            $activePlan = $child->memorizationPlans->first();
            $items = $activePlan?->items ?? collect();
            $planProgress = $items->isEmpty()
                ? 0
                : round($items->where('status', 'done')->count() / $items->count() * 100, 1);

            $childProfile = $child->childProfile;

            return [
                'child' => $child,
                'profile' => $childProfile,
                'activePlan' => $activePlan,
                'planProgress' => $planProgress,
                'todaySessionsCount' => $todaySessions->count(),
                'todayAyahs' => $todaySessions->sum('ayahs_count'),
                'weekSessionsCount' => $sessions->count(),
                'weekAyahs' => $sessions->sum('ayahs_count'),
                'dueReviews' => (int) ($dueReviews[$child->id] ?? 0),
                'overdueReviews' => (int) ($overdueReviews[$child->id] ?? 0),
                'currentStreak' => $childProfile?->current_streak ?? 0,
                'level' => $childProfile?->current_level ?? 1,
                'levelName' => $childProfile?->getLevelName() ?? 'بذرة 🌱',
            ];
        });

        // Pending invitations
        $pendingInvitations = $parent->children()
            ->wherePivot('status', 'pending')
            ->get();

        return view('parent.dashboard', compact('childrenData', 'pendingInvitations'));
    }

    /**
     * عدد الصفوف لكل مستخدم باستعلام واحد.
     *
     * @return Collection<int, int>
     */
    private function countsByUser($query)
    {
        return $query
            ->selectRaw('user_id, count(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');
    }
}
