<?php

namespace App\Http\Controllers\Child;

use App\Http\Controllers\Controller;
use App\Models\ReviewQueue;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * مراجعة الطفل: الآيات المستحقة اليوم (بما فيها المتأخرة) مع تقييم سريع.
     */
    public function index(): View
    {
        $child = Auth::user();
        $profile = $child->childProfile;

        $reviews = ReviewQueue::where('user_id', $child->id)
            ->where('status', 'due')
            ->whereDate('due_date', '<=', today())
            ->with('ayah.surah')
            ->orderBy('due_date')
            ->orderBy('interval_days')
            ->limit(30)
            ->get();

        return view('child.review.index', [
            'reviews' => $reviews,
            'overdueCount' => $reviews->filter(fn (ReviewQueue $review) => $review->isOverdue())->count(),
            'nextDueDate' => ReviewQueue::where('user_id', $child->id)
                ->where('status', 'due')
                ->whereDate('due_date', '>', today())
                ->min('due_date'),
            'totalStars' => $profile?->total_stars ?? 0,
        ]);
    }
}
