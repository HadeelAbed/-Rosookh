<?php

namespace App\Http\Controllers\Child;

use App\Http\Controllers\Controller;
use App\Models\Ayah;
use App\Models\AyahTafsir;
use App\Models\ChildProfile;
use App\Models\PlanItem;
use App\Models\Recitation;
use App\Models\Session;
use App\Models\SessionAyah;
use App\Services\MemorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * خطوات المهمة: 1 استمع، 2 اقرأ، 3 سمّع.
     */
    public function show(Request $request, PlanItem $planItem): View
    {
        return $this->renderTask($planItem, (int) $request->query('step', 1));
    }

    public function memorize(PlanItem $planItem): View
    {
        return $this->renderTask($planItem, 2);
    }

    public function recite(PlanItem $planItem): View
    {
        return $this->renderTask($planItem, 3);
    }

    private function renderTask(PlanItem $planItem, int $step): View
    {
        $planItem->loadMissing('plan', 'surah');
        abort_unless($planItem->plan?->user_id === Auth::id(), 403);
        abort_unless($planItem->surah, 404);

        $ayahs = Ayah::where('surah_id', $planItem->surah_id)
            ->whereBetween('number_in_surah', [$planItem->ayah_start, $planItem->ayah_end])
            ->orderBy('number_in_surah')
            ->with('audioFiles.recitation', 'tafsirs')
            ->get();

        $defaultReciter = Recitation::where('is_default', true)->value('slug');

        $taskAyahs = $ayahs->map(fn (Ayah $ayah) => [
            'id' => $ayah->id,
            'number' => $ayah->number_in_surah,
            'text' => $ayah->text_uthmani,
            'audio' => $this->audioUrlFor($ayah, $defaultReciter),
        ])->values();

        $plan = $planItem->plan;

        return view('child.task.show', [
            'task' => $planItem,
            'plan' => $plan,
            'ayahs' => $ayahs,
            'taskAyahs' => $taskAyahs,
            'ayahTafsirs' => $ayahs->mapWithKeys(fn (Ayah $ayah) => [
                $ayah->id => $ayah->tafsirFor(AyahTafsir::AUDIENCE_KIDS),
            ]),
            'startStep' => max(1, min(3, $step)),
            'planProgress' => $plan->getProgressPercent(),
            'reciterName' => Recitation::where('is_default', true)->value('name_ar') ?? 'القارئ',
        ]);
    }

    /**
     * تسجيل الاستماع أو القراءة (حتى لو لم يُكمل الطفل التسميع).
     */
    public function activity(Request $request, PlanItem $planItem): JsonResponse
    {
        $planItem->loadMissing('plan', 'surah');
        abort_unless($planItem->plan?->user_id === Auth::id(), 403);

        $data = $request->validate([
            'type' => ['required', 'in:listen,read'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:36000'],
        ]);

        $user = Auth::user();
        $seconds = (int) ($data['duration_seconds'] ?? 0);

        $activity = $data['type'];
        // القاعدة تقبل listen/memorize، لذلك تُحفظ القراءة كـ memorize مع وسم النشاط في metadata.
        $dbType = $activity === 'listen' ? 'listen' : 'memorize';

        $today = Session::where('user_id', $user->id)
            ->where('type', $dbType)
            ->where('status', 'completed')
            ->whereDate('started_at', today())
            ->get();

        $existing = $today->first(fn (Session $session) => ($session->metadata['plan_item_id'] ?? null) === $planItem->id
            && ($session->metadata['activity'] ?? null) === $activity);

        if ($existing) {
            $existing->update([
                'duration_seconds' => $existing->duration_seconds + $seconds,
                // الاستماع والقراءة نشاط تدريبي، لا تُحسب آيات محفوظة
                'ayahs_count' => 0,
                'ended_at' => now(),
            ]);
            $session = $existing;
        } else {
            $session = Session::create([
                'user_id' => $user->id,
                'plan_id' => $planItem->plan_id,
                'type' => $dbType,
                'status' => 'completed',
                'started_at' => now()->subSeconds($seconds),
                'ended_at' => now(),
                'duration_seconds' => $seconds,
                // الاستماع والقراءة نشاط تدريبي، لا تُحسب آيات محفوظة
                'ayahs_count' => 0,
                'metadata' => [
                    'activity' => $activity,
                    'plan_item_id' => $planItem->id,
                    'surah_id' => $planItem->surah_id,
                    'ayah_start' => $planItem->ayah_start,
                    'ayah_end' => $planItem->ayah_end,
                ],
            ]);
        }

        return response()->json([
            'ok' => true,
            'session_id' => $session->id,
            'activity' => $activity,
            'ayahs' => $planItem->ayahs_count,
        ]);
    }

    /**
     * حفظ نتيجة التسميع: الجلسة، تقييم كل آية، المهمة، النجوم، السلسلة والمراجعات.
     */
    public function complete(Request $request, PlanItem $planItem, MemorizationService $service): JsonResponse
    {
        $planItem->loadMissing('plan', 'surah');
        abort_unless($planItem->plan?->user_id === Auth::id(), 403);

        $data = $request->validate([
            // التقييم اختياري: الطفل ممكن يخلّص التسميع بدون ما يضغط أزرار التقييم
            'ratings' => ['nullable', 'array'],
            'ratings.*' => ['required', 'in:perfect,good,needs_work'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ], [
            'ratings.*.in' => 'تقييم الآية غير معروف، جرّب مرة أخرى.',
            'duration_seconds.*' => 'مدة الجلسة غير صالحة.',
        ]);

        $ayahs = Ayah::where('surah_id', $planItem->surah_id)
            ->whereBetween('number_in_surah', [$planItem->ayah_start, $planItem->ayah_end])
            ->orderBy('number_in_surah')
            ->get();

        abort_if($ayahs->isEmpty(), 422);

        // الآيات التي لم تُقيَّم تُحسب «جيد» لأنها مرّت بخطوات الاستماع والقراءة.
        $ratingsInput = $data['ratings'] ?? [];

        $ratings = $ayahs->mapWithKeys(fn (Ayah $ayah) => [
            $ayah->id => $ratingsInput[$ayah->id]
                ?? $ratingsInput[(string) $ayah->id]
                ?? 'good',
        ]);

        $perfect = $ratings->filter(fn ($r) => $r === 'perfect')->count();
        $good = $ratings->filter(fn ($r) => $r === 'good')->count();
        $needsWork = $ratings->filter(fn ($r) => $r === 'needs_work')->count();

        $user = Auth::user();
        $profile = $user->childProfile;

        // ضغطة مزدوجة أو إعادة إرسال سريعة (تحديث الصفحة بعد الحفظ) لا تُنشئ جلسة
        // ثانية ولا تُضاعف النجوم والنقاط والمراجعات لنفس المهمة.
        $recent = Session::where('user_id', $user->id)
            ->where('type', 'recite')
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subMinute())
            ->get()
            ->first(fn (Session $session) => (int) ($session->metadata['plan_item_id'] ?? 0) === $planItem->id);

        if ($recent) {
            return response()->json([
                'ok' => true,
                'duplicate' => true,
                'stars' => 0,
                'points' => 0,
                'total_stars' => $profile?->total_stars ?? 0,
                'streak' => $profile?->current_streak ?? 0,
                'level_name' => $profile?->getLevelName() ?? '',
                'level_progress' => round($profile?->getNextLevelProgress() ?? 0),
                'plan_completed' => false,
                'plan_percent' => $planItem->plan?->getProgressPercent() ?? 0,
                'summary' => [
                    'surah' => $planItem->surah->name_ar,
                    'ayah_start' => $planItem->ayah_start,
                    'ayah_end' => $planItem->ayah_end,
                    'ayahs' => $recent->ayahs_count,
                    'perfect' => $recent->perfect_count,
                    'good' => max(0, $recent->ayahs_count - $recent->perfect_count - $recent->mistakes_count),
                    'needs_work' => $recent->mistakes_count,
                    'minutes' => max(1, (int) round($recent->duration_seconds / 60)),
                ],
                'next' => null,
            ]);
        }

        $result = DB::transaction(function () use ($planItem, $ayahs, $ratings, $perfect, $good, $needsWork, $user, $profile, $data, $service) {
            $session = Session::create([
                'user_id' => $user->id,
                'plan_id' => $planItem->plan_id,
                'type' => 'recite',
                'status' => 'completed',
                'started_at' => now()->subSeconds((int) ($data['duration_seconds'] ?? 0)),
                'ended_at' => now(),
                'duration_seconds' => (int) ($data['duration_seconds'] ?? 0),
                'ayahs_count' => $ayahs->count(),
                'perfect_count' => $perfect,
                'mistakes_count' => $needsWork,
                'metadata' => [
                    'plan_item_id' => $planItem->id,
                    'surah_id' => $planItem->surah_id,
                    'ayah_start' => $planItem->ayah_start,
                    'ayah_end' => $planItem->ayah_end,
                ],
            ]);

            foreach ($ayahs as $ayah) {
                $rating = $ratings[$ayah->id];

                SessionAyah::create([
                    'session_id' => $session->id,
                    'ayah_id' => $ayah->id,
                    'status' => $rating === 'perfect' ? 'memorized' : ($rating === 'good' ? 'memorized' : 'needs_review'),
                    'is_perfect' => $rating === 'perfect',
                    'attempts' => 1,
                ]);

                // كل آية تُسمَّع تدخل دورة المراجعة: المتقنة بعد 3 أيام، الجيدة بعد يوم، والمتعثرة اليوم
                $reviewInDays = match ($rating) {
                    'perfect' => 3,
                    'good' => 1,
                    default => 0,
                };

                $service->scheduleReview($user->id, $ayah->id, $session->id, $planItem->id, $reviewInDays);
            }

            // المهمة تُنجز دائماً (مع جدولة مراجعة للآيات المتعثرة) حتى تتقدم رحلة الطفل.
            $planItem->markDone($session->id);

            $stars = max(1, $perfect * 2 + $good);
            $points = (int) config('gamification.child_points.task_completed', 10) + $perfect * 2;

            if ($profile) {
                $profile->update([
                    'total_stars' => $profile->total_stars + $stars,
                    'total_points' => $profile->total_points + $points,
                ]);
                $service->updateStreak($user);
                $this->applyLevelUp($profile->fresh());
            }

            if ($profile && $profile->fresh()->total_stars > 0) {
                $service->awardAchievement($user->id, 'first_star');
            }
            if ($profile && $profile->fresh()->total_stars >= 5) {
                $service->awardAchievement($user->id, 'five_stars');
            }
            if ($needsWork === 0 && $ayahs->isNotEmpty()) {
                $service->awardAchievement($user->id, 'perfect_day');
            }

            $plan = $planItem->plan;
            $remaining = $plan->items()
                ->whereIn('status', ['pending', 'in_progress', 'needs_review'])
                ->count();

            if ($remaining === 0) {
                $plan->markCompleted();
                if ($plan->type === 'surah') {
                    $service->awardAchievement($user->id, 'first_surah', ['plan_id' => $plan->id]);
                }
            }

            return [
                'session' => $session,
                'stars' => $stars,
                'points' => $points,
                'plan_completed' => $remaining === 0,
                'plan_percent' => $plan->fresh()->getProgressPercent(),
                'next' => $plan->getNextItem(),
            ];
        });

        $profile = $profile?->fresh();

        return response()->json([
            'ok' => true,
            'stars' => $result['stars'],
            'points' => $result['points'],
            'total_stars' => $profile?->total_stars ?? 0,
            'streak' => $profile?->current_streak ?? 0,
            'level_name' => $profile?->getLevelName() ?? '',
            'level_progress' => round($profile?->getNextLevelProgress() ?? 0),
            'plan_completed' => $result['plan_completed'],
            'plan_percent' => $result['plan_percent'],
            'summary' => [
                'surah' => $planItem->surah->name_ar,
                'ayah_start' => $planItem->ayah_start,
                'ayah_end' => $planItem->ayah_end,
                'ayahs' => $ayahs->count(),
                'perfect' => $perfect,
                'good' => $good,
                'needs_work' => $needsWork,
                'minutes' => max(1, (int) round(($data['duration_seconds'] ?? 0) / 60)),
            ],
            'next' => $result['next'] ? [
                'surah' => $result['next']->surah?->name_ar,
                'range' => $result['next']->ayah_start.'–'.$result['next']->ayah_end,
                'url' => route('child.task.show', $result['next']),
            ] : null,
        ]);
    }

    private function applyLevelUp(ChildProfile $profile): void
    {
        $levels = config('gamification.child_levels', []);
        $level = $profile->current_level;

        foreach ($levels as $number => $minPoints) {
            if ($profile->total_points >= $minPoints && $number > $level) {
                $level = $number;
            }
        }

        if ($level !== $profile->current_level) {
            $profile->update(['current_level' => $level]);
        }
    }

    private function audioUrlFor(Ayah $ayah, ?string $defaultReciter): ?string
    {
        $files = $ayah->audioFiles;

        if ($files->isEmpty()) {
            return null;
        }

        if ($defaultReciter) {
            $preferred = $files->first(fn ($file) => $file->recitation?->slug === $defaultReciter);
            if ($preferred) {
                return $preferred->url;
            }
        }

        return $files->first()->url;
    }
}
