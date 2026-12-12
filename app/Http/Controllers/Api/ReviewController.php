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

        // نطاق على العمود مباشرة يستخدم الفهرس، بخلاف whereDate
        if ($filter === 'overdue') {
            $query->where('due_date', '<', today()->startOfDay());
        } elseif ($filter === 'due') {
            $query->where('due_date', '<=', today()->endOfDay());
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

        // كل العدّادات في استعلام واحد بدل خمسة
        $dayStart = today()->startOfDay();
        $dayEnd = today()->endOfDay();

        $row = ReviewQueue::where('user_id', $userId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'due' AND due_date <= ? THEN 1 ELSE 0 END) as due_count", [$dayEnd])
            ->selectRaw("SUM(CASE WHEN status = 'due' AND due_date < ? THEN 1 ELSE 0 END) as overdue_count", [$dayStart])
            ->selectRaw("SUM(CASE WHEN status = 'due' AND due_date >= ? AND due_date <= ? THEN 1 ELSE 0 END) as due_today", [$dayStart, $dayEnd])
            ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count")
            ->first();

        $avgEase = ReviewQueue::where('user_id', $userId)
            ->where('repetitions', '>', 0)
            ->avg('ease_factor');

        return response()->json([
            'total' => (int) $row->total,
            'due' => (int) $row->due_count,
            'overdue' => (int) $row->overdue_count,
            'completed' => (int) $row->completed_count,
            'average_ease_factor' => round($avgEase ?? 2.5, 1),
            'due_today' => (int) $row->due_today,
        ]);
    }
}
