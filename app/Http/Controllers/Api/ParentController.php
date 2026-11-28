<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReviewQueue;
use App\Models\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ParentController extends Controller
{
    public function children(): JsonResponse
    {
        $parent = Auth::user();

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

        $children = $children->map(function ($child) use ($weekSessions, $dueReviews, $overdueReviews) {
            $sessions = $weekSessions->get($child->id, collect());
            $todaySessions = $sessions->filter(fn (Session $session) => $session->started_at?->isToday());

            $activePlan = $child->memorizationPlans->first();
            $items = $activePlan?->items ?? collect();
            $childProfile = $child->childProfile;

            return [
                'id' => $child->id,
                'nickname' => $childProfile?->nickname ?? $child->name,
                'age' => $childProfile?->getAge(),
                'avatar' => $childProfile?->avatar_id,
                'level' => $childProfile?->current_level ?? 1,
                'level_name' => $childProfile?->getLevelName(),
                'stars' => $childProfile?->total_stars ?? 0,
                'points' => $childProfile?->total_points ?? 0,
                'current_streak' => $childProfile?->current_streak ?? 0,
                'active_plan' => $activePlan ? [
                    'id' => $activePlan->id,
                    'name' => $activePlan->name,
                    'progress' => $items->isEmpty()
                        ? 0
                        : round($items->where('status', 'done')->count() / $items->count() * 100, 1),
                    'completed_ayahs' => (int) $items->where('status', 'done')->sum('ayahs_count'),
                    'total_ayahs' => (int) $items->sum('ayahs_count'),
                ] : null,
                'today_sessions' => $todaySessions->count(),
                'today_ayahs' => $todaySessions->sum('ayahs_count'),
                'week_sessions' => $sessions->count(),
                'week_ayahs' => $sessions->sum('ayahs_count'),
                'due_reviews' => (int) ($dueReviews[$child->id] ?? 0),
                'overdue_reviews' => (int) ($overdueReviews[$child->id] ?? 0),
            ];
        });

        return response()->json($children);
    }

    public function encourage(Request $request): JsonResponse
    {
        $request->validate([
            'child_id' => 'required|exists:users,id',
            'message' => 'nullable|string|max:500',
        ]);

        $parent = Auth::user();

        // Verify the child is linked to this parent
        $link = $parent->children()
            ->where('child_id', $request->child_id)
            ->wherePivot('status', 'active')
            ->first();

        if (! $link) {
            return response()->json(['error' => 'Child not linked to you'], 403);
        }

        // In a real implementation, this would create a notification for the child
        // For now, we just return success
        return response()->json([
            'message' => 'تم إرسال التشجيع بنجاح',
            'child_id' => $request->child_id,
        ]);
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
