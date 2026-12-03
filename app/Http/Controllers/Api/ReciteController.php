<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ayah;
use App\Models\ReviewQueue;
use App\Models\Session;
use App\Models\SessionAyah;
use App\Services\MemorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReciteController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        $request->validate([
            'surah_id' => 'required|exists:surahs,id',
            'ayah_start' => 'required|integer|min:1',
            // نطاق معكوس (النهاية قبل البداية) كان يُنشئ جلسة بلا آيات
            'ayah_end' => 'required|integer|min:1|gte:ayah_start',
        ]);

        $session = Session::create([
            'user_id' => Auth::id(),
            'plan_id' => null,
            'type' => 'recite',
            'status' => 'in_progress',
            'started_at' => now(),
            'metadata' => [
                'surah_id' => $request->surah_id,
                'ayah_start' => $request->ayah_start,
                'ayah_end' => $request->ayah_end,
            ],
        ]);

        return response()->json([
            'session' => $session,
            'ayahs' => Ayah::where('surah_id', $request->surah_id)
                ->whereBetween('number_in_surah', [$request->ayah_start, $request->ayah_end])
                ->orderBy('number_in_surah')
                ->get(['id', 'number_in_surah', 'text_uthmani', 'text_simple']),
        ]);
    }

    public function saveRating(Request $request): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|exists:sessions,id',
            'ayah_id' => 'required|exists:ayahs,id',
            'rating' => 'required|in:perfect,good,needs_work',
            'revealed' => 'boolean',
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
                'status' => $request->rating === 'perfect' ? 'memorized' : 'needs_review',
                'is_perfect' => $request->rating === 'perfect',
                'attempts' => $request->integer('attempts', 1),
            ]
        );

        return response()->json($sessionAyah);
    }

    public function complete(Request $request, MemorizationService $service): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|exists:sessions,id',
            // يحق للطفل يحفظ جلسته حتى لو ما قيّم ولا آية — الحفظ لا يفشل بسبب قائمة فاضية
            'ratings' => 'present|array',
            'ratings.*.ayah_id' => 'required|exists:ayahs,id',
            'ratings.*.rating' => 'required|in:perfect,good,needs_work',
            'ratings.*.revealed' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $session = Session::findOrFail($request->session_id);

        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // إعادة الإرسال (ضعف ضغطة أو إعادة تحميل) ما تُحسب جلسة ثانية
        if ($session->status === 'completed') {
            return response()->json($session->fresh());
        }

        $perfectCount = 0;
        $mistakesCount = 0;

        foreach ($request->ratings as $rating) {
            $isPerfect = $rating['rating'] === 'perfect';

            SessionAyah::updateOrCreate(
                [
                    'session_id' => $session->id,
                    'ayah_id' => $rating['ayah_id'],
                ],
                [
                    'status' => $isPerfect ? 'memorized' : 'needs_review',
                    'is_perfect' => $isPerfect,
                    'attempts' => 1,
                ]
            );

            if ($isPerfect) {
                $perfectCount++;
            } else {
                $mistakesCount++;
            }
        }

        $session->update([
            'status' => 'completed',
            'ended_at' => now(),
            'duration_seconds' => $session->started_at->diffInSeconds(now()),
            'ayahs_count' => count($request->ratings),
            'perfect_count' => $perfectCount,
            'mistakes_count' => $mistakesCount,
            'notes' => $request->notes,
        ]);

        $user = $session->user;

        // الآية التي هي أصلاً في قائمة المراجعة: التسميع يُقدّم موعدها
        // (بدل أن تبقى مستحقة للأبد)، والأخرى تحتاج عملاً تدخل القائمة اليوم.
        foreach ($request->ratings as $rating) {
            $existing = ReviewQueue::where('user_id', $session->user_id)
                ->where('ayah_id', $rating['ayah_id'])
                ->where('status', '!=', 'completed')
                ->first();

            $score = match ($rating['rating']) {
                'perfect' => 5,
                'good' => 4,
                default => 2,
            };

            if ($existing) {
                $service->completeReview($existing, $score);
            } else {
                // آية جديدة في دورة المراجعة بنفس تأخير مسار الطفل (متقنة ٣ أيام، جيدة يوماً، متعثرة اليوم)
                $service->scheduleReview(
                    $session->user_id,
                    $rating['ayah_id'],
                    $session->id,
                    null,
                    $service->reviewDelayForRating($rating['rating'])
                );
            }
        }

        // السلسلة والإنجازات حتى تتحدّث لوحة المتابعة
        $service->updateStreak($user, count($request->ratings));

        if ($mistakesCount === 0 && $perfectCount > 0) {
            $service->awardAchievement($user->id, 'perfect_recite');
        }

        if ($user->sessions()->completed()->count() === 1) {
            $service->awardAchievement($user->id, 'first_session');
        }

        return response()->json($session->fresh());
    }
}
