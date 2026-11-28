<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReviewQueue;
use App\Services\MemorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function due(Request $request): JsonResponse
    {
        // سقف أعلى حتى لا يُستنزف الخادم بطلب واحد
        $limit = max(1, min($request->integer('limit', 20), 100));
        $filter = $request->get('filter', 'due'); // due, overdue, all

        $query = ReviewQueue::where('user_id', Auth::id())
            ->where('status', 'due')
            ->with('ayah.surah');

        if ($filter === 'overdue') {
            $query->where('due_date', '<', now()->toDateString());
        } elseif ($filter === 'due') {
            $query->where('due_date', '<=', now()->toDateString());
        }

        $reviews = $query->orderBy('due_date')
            ->orderBy('interval_days')
            ->limit($limit)
            ->get()
            ->map(function ($review) {
                return [
                    'id' => $review->id,
                    'ayah' => [
                        'id' => $review->ayah->id,
                        'number_in_surah' => $review->ayah->number_in_surah,
                        'number_in_quran' => $review->ayah->number_in_quran,
                        'text_uthmani' => $review->ayah->text_uthmani,
                        'text_simple' => $review->ayah->text_simple,
                        'page_number' => $review->ayah->page_number,
                        'juz_number' => $review->ayah->juz_number,
                        'surah' => $review->ayah->surah->only(['id', 'number', 'name_ar']),
                    ],
                    'due_date' => $review->due_date,
                    'interval_days' => $review->interval_days,
                    'ease_factor' => $review->ease_factor,
                    'repetitions' => $review->repetitions,
                    'is_overdue' => $review->isOverdue(),
                ];
            });

        return response()->json($reviews);
    }

    public function complete(Request $request): JsonResponse
    {
        $request->validate([
            'review_id' => 'required|exists:review_queue,id',
            'rating' => 'required|integer|min:0|max:5',
        ]);

        $review = ReviewQueue::findOrFail($request->review_id);

        if ($review->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // نستخدم نفس منطق الخدمة المستخدم في بقية الشاشات (تقييم + نقاط)
        $updated = app(MemorizationService::class)
            ->completeReview($review, $request->integer('rating'));

        return response()->json($updated);
    }

    public function stats(): JsonResponse
    {
        $userId = Auth::id();

        $total = ReviewQueue::where('user_id', $userId)->count();
        $due = ReviewQueue::where('user_id', $userId)
            ->where('status', 'due')
            ->where('due_date', '<=', now()->toDateString())
            ->count();
        $overdue = ReviewQueue::where('user_id', $userId)
            ->where('status', 'due')
            ->where('due_date', '<', now()->toDateString())
            ->count();
        $completed = ReviewQueue::where('user_id', $userId)
            ->where('status', 'completed')
            ->count();

        $avgEase = ReviewQueue::where('user_id', $userId)
            ->where('repetitions', '>', 0)
            ->avg('ease_factor');

        return response()->json([
            'total' => $total,
            'due' => $due,
            'overdue' => $overdue,
            'completed' => $completed,
            'average_ease_factor' => round($avgEase ?? 2.5, 1),
            'due_today' => ReviewQueue::where('user_id', $userId)
                ->where('status', 'due')
                ->where('due_date', now()->toDateString())
                ->count(),
        ]);
    }
}
