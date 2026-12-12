<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ayah;
use App\Models\PlanItem;
use App\Models\Session;
use App\Models\SessionAyah;
use App\Services\MemorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
            // المهمة تُثبّت هنا، فلا ترتبط الجلسة بأول عنصر in_progress لاحقاً
            'metadata' => ['plan_item_id' => $planItem->id],
        ]);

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

        // لا يُقبل وسم آية خارج نطاق المهمة التي فُتحت لها الجلسة
        $item = $this->sessionPlanItem($session);

        if ($item && ! $this->ayahBelongsToItem((int) $request->ayah_id, $item)) {
            return response()->json(['error' => 'Ayah is outside this plan item'], 422);
        }

        // العنصر يصير جارياً مع أول آية تُوسم، لا بمجرد فتح الصفحة
        if ($item && $item->status === 'pending') {
            $item->markInProgress();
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
        // العدّادات تُحسب من سجل الآيات في الخادم، فلا يُقبل شيء منها من العميل
        $request->validate([
            'session_id' => 'required|exists:sessions,id',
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
        $currentItem = $this->sessionPlanItem($session);
        $sessionAyahs = $session->sessionAyahs()->get();

        // الآيات التي وُسمت فعلًا (المتقنة وتلك التي تحتاج مراجعة)، دون المتخطّاة
        $attempted = $sessionAyahs
            ->whereIn('status', ['memorized', 'needs_review'])
            ->keyBy('ayah_id');

        if ($attempted->isEmpty()) {
            return response()->json(['error' => 'No ayahs were recorded in this session'], 422);
        }

        $ayahsCount = $attempted->count();
        $perfectCount = $attempted->where('is_perfect', true)->count();
        $mistakesCount = $ayahsCount - $perfectCount;

        // المهمة تُنجز فقط إذا سُجّلت كل آيات نطاقها متقنةً — لا بقرار العميل
        $itemCompleted = $currentItem !== null && $this->itemFullyMemorized($currentItem, $attempted);

        $session->update([
            'status' => 'completed',
            'ended_at' => now(),
            'duration_seconds' => $session->started_at->diffInSeconds(now()),
            'ayahs_count' => $ayahsCount,
            'perfect_count' => $perfectCount,
            'mistakes_count' => $mistakesCount,
            'notes' => $request->notes,
        ]);

        // كل آية محفوظة تدخل دورة المراجعة بنفس تأخير بقية المسارات
        foreach ($attempted as $sessionAyah) {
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
                if ($itemCompleted) {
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

    /**
     * المهمة التي فُتحت لها الجلسة: المثبّتة في metadata، وإلا الجارية، وإلا التالية.
     */
    private function sessionPlanItem(Session $session): ?PlanItem
    {
        $plan = $session->plan;

        if (! $plan) {
            return null;
        }

        $fixedId = $session->metadata['plan_item_id'] ?? null;

        if ($fixedId) {
            $item = $plan->items()->whereKey($fixedId)->first();

            if ($item) {
                return $item;
            }
        }

        return $plan->items()->where('status', 'in_progress')->first() ?? $plan->getNextItem();
    }

    private function ayahBelongsToItem(int $ayahId, PlanItem $item): bool
    {
        return Ayah::whereKey($ayahId)
            ->where('surah_id', $item->surah_id)
            ->whereBetween('number_in_surah', [$item->ayah_start, $item->ayah_end])
            ->exists();
    }

    /**
     * كل آيات نطاق المهمة مسجّلة في هذه الجلسة ومتقنة؟
     *
     * @param  Collection<int, SessionAyah>  $attempted
     */
    private function itemFullyMemorized(PlanItem $item, Collection $attempted): bool
    {
        $itemAyahs = Ayah::where('surah_id', $item->surah_id)
            ->whereBetween('number_in_surah', [$item->ayah_start, $item->ayah_end])
            ->pluck('id');

        if ($itemAyahs->isEmpty()) {
            return false;
        }

        return $itemAyahs->every(function (int $ayahId) use ($attempted): bool {
            $sessionAyah = $attempted->get($ayahId);

            return $sessionAyah !== null
                && $sessionAyah->status === 'memorized'
                && $sessionAyah->is_perfect === true;
        });
    }
}
