<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlanItem;
use App\Models\Session;
use App\Models\SessionAyah;
use App\Services\MemorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemorizeController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        $request->validate([
            'plan_item_id' => 'required|exists:plan_items,id',
        ]);

        $planItem = PlanItem::with('plan')->findOrFail($request->plan_item_id);

        // Verify ownership
        if ($planItem->plan->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $session = Session::create([
            'user_id' => Auth::id(),
            'plan_id' => $planItem->plan_id,
            'type' => 'memorize',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        // Mark plan item as in progress
        $planItem->update(['status' => 'in_progress']);

        return response()->json([
            'session' => $session,
            'plan_item' => $planItem->load('surah'),
        ]);
    }

    public function updateAyahStatus(Request $request): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|exists:sessions,id',
            'ayah_id' => 'required|exists:ayahs,id',
            'status' => 'required|in:memorized,needs_review,skipped',
            'is_perfect' => 'boolean',
            'audio_path' => 'nullable|string',
        ]);

        $session = Session::findOrFail($request->session_id);

        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $sessionAyah = SessionAyah::updateOrCreate(
            [
                'session_id' => $session->id,
                'ayah_id' => $request->ayah_id,
            ],
            [
                'status' => $request->status,
                'is_perfect' => $request->boolean('is_perfect'),
                'audio_path' => $request->audio_path,
                'attempts' => $request->integer('attempts', 1),
            ]
        );

        return response()->json($sessionAyah);
    }

    public function complete(Request $request, MemorizationService $service): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|exists:sessions,id',
            'perfect_count' => 'integer|min:0',
            'mistakes_count' => 'integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $session = Session::findOrFail($request->session_id);

        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($session->status === 'completed') {
            return response()->json($session->fresh());
        }

        $plan = $session->plan;
        $currentItem = $plan?->getNextItem();
        $sessionAyahs = $session->sessionAyahs()->get();

        // عدد الآيات المنجزة: آيات المهمة كاملة، أو ما وُسم داخل الجلسة إن لم توجد مهمة
        $ayahsCount = max($sessionAyahs->count(), (int) ($currentItem?->ayahs_count ?? 0));
        $mistakesCount = $request->integer('mistakes_count');

        $session->update([
            'status' => 'completed',
            'ended_at' => now(),
            'duration_seconds' => $session->started_at->diffInSeconds(now()),
            'ayahs_count' => $ayahsCount,
            'perfect_count' => $request->integer('perfect_count'),
            'mistakes_count' => $mistakesCount,
            'notes' => $request->notes,
        ]);

        // كل آية محفوظة تدخل دورة المراجعة بنفس تأخير بقية المسارات
        foreach ($sessionAyahs as $sessionAyah) {
            $service->scheduleReview(
                $session->user_id,
                $sessionAyah->ayah_id,
                $session->id,
                $currentItem?->id,
                $service->reviewDelayForRating($sessionAyah->is_perfect ? 'perfect' : 'needs_review')
            );
        }

        // Update plan item status
        if ($plan) {
            if ($currentItem) {
                if ($mistakesCount === 0) {
                    $currentItem->markDone($session->id);
                } else {
                    $currentItem->markNeedsReview();
                }
            }

            // Check if plan completed
            if ($plan->items()->where('status', '!=', 'done')->count() === 0) {
                $plan->markCompleted();
                $service->awardAchievement($session->user_id, 'first_surah', [
                    'plan_id' => $plan->id,
                    'surah_id' => $plan->target_surah_id,
                ]);
            }
        }

        // السلسلة والإنجازات حتى تتحدّث لوحة المتابعة
        $service->updateStreak($session->user, $ayahsCount);

        if ($session->user->sessions()->completed()->count() === 1) {
            $service->awardAchievement($session->user_id, 'first_session');
        }

        return response()->json($session->fresh());
    }
}
