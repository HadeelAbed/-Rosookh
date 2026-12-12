<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\RecitationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\SurahController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Adult\DashboardController as AdultDashboardController;
use App\Http\Controllers\Adult\FamilyController;
use App\Http\Controllers\Adult\SavedAyahController;
use App\Http\Controllers\Api\MemorizeController as ApiMemorizeController;
use App\Http\Controllers\Api\PlanController as ApiPlanController;
use App\Http\Controllers\Api\ReciteController as ApiReciteController;
use App\Http\Controllers\Api\ReviewController as ApiReviewController;
use App\Http\Controllers\Api\TasmeeProgressController as ApiTasmeeProgressController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Child\DashboardController as ChildDashboardController;
use App\Http\Controllers\Child\ProgressController;
use App\Http\Controllers\Child\ReviewController;
use App\Http\Controllers\Child\TaskController;
use App\Http\Controllers\Child\TreeController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\Parent\ChildController as ParentChildController;
use App\Http\Controllers\Parent\DashboardController as ParentDashboardController;
use App\Http\Controllers\Parent\RecordingSheetController;
use App\Http\Controllers\StorageFileController;
use App\Models\AudioFile;
use App\Models\Ayah;
use App\Models\Encouragement;
use App\Models\MemorizationPlan;
use App\Models\ParentChild;
use App\Models\PlanItem;
use App\Models\Recitation;
use App\Models\ReviewQueue;
use App\Models\SavedAyah;
use App\Models\Surah;
use App\Models\User;
use App\Services\MemorizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
})->name('home');

/*
 * بديل storage:link على الاستضافات التي تمنع symlink.
 * الروابط التي يولّدها Storage::url() تبقى /storage/... وتُخدَم من هنا.
 */
Route::get('storage/{path}', StorageFileController::class)
    ->where('path', '.*')
    ->name('storage.file');

Route::view('privacy', 'legal.privacy')->name('legal.privacy');
Route::view('terms', 'legal.terms')->name('legal.terms');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:register');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.update');

    // خطوة التحقق الثانية بعد كلمة المرور (حسابات الإدارة)
    Route::get('two-factor-challenge', [TwoFactorChallengeController::class, 'create'])
        ->middleware('throttle:10,1')
        ->name('two-factor.login');
    Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:5,1');
    Route::post('two-factor-challenge/resend', [TwoFactorChallengeController::class, 'resend'])
        ->middleware('throttle:3,1')
        ->name('two-factor.resend');
});

/*
|--------------------------------------------------------------------------
| Protected Routes (Authenticated)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('verify-email', [EmailVerificationPromptController::class, '__invoke'])->name('verification.notice');
    Route::get('verify-email/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationPromptController::class, 'store'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // تغيير كلمة المرور للمستخدم المسجّل (من صفحة الإعدادات والملف الشخصي)
    Route::put('profile/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('profile.password.update');

    // Feedback (رأيك يهمنا)
    Route::post('feedback', [FeedbackController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('feedback.store');

    // User profile
    Route::get('profile', fn () => view('profile.edit'))->name('profile.edit');
});

/*
|--------------------------------------------------------------------------
| Adult Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:adult|admin'])->prefix('dashboard')->name('adult.')->group(function () {
    Route::get('/', [AdultDashboardController::class, 'index'])->name('dashboard');
    Route::get('plan', fn () => view('adult.plan.index', [
        'plans' => auth()->user()->memorizationPlans()
            ->with(['targetSurah', 'items'])
            ->latest()
            ->get(),
    ]))->name('plan.index');
    Route::get('plan/create', fn () => view('adult.plan.create', [
        'surahs' => Surah::orderBy('number')->get(),
    ]))->name('plan.create');
    Route::post('plan', function (Request $request, MemorizationService $service) {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'target_type' => ['required', 'in:surah,juz,page_range,custom'],
            'target_surah_id' => ['nullable', 'integer', 'exists:surahs,id'],
            'target_juz' => ['nullable', 'integer', 'min:1', 'max:30'],
            'start_page' => ['nullable', 'integer', 'min:1', 'max:604'],
            'end_page' => ['nullable', 'integer', 'min:1', 'max:604'],
            'start_surah_id' => ['nullable', 'integer', 'exists:surahs,id'],
            'start_ayah' => ['nullable', 'integer', 'min:1'],
            'end_surah_id' => ['nullable', 'integer', 'exists:surahs,id'],
            'end_ayah' => ['nullable', 'integer', 'min:1'],
            'daily_target_ayahs' => ['nullable', 'integer', 'min:1', 'max:50'],
            'weekly_target_sessions' => ['nullable', 'integer', 'min:1', 'max:7'],
            'start_date' => ['required', 'date'],
        ]);

        $type = $data['target_type'];

        if ($type === 'custom') {
            $startAyah = Ayah::where('surah_id', $data['start_surah_id'] ?? null)
                ->where('number_in_surah', $data['start_ayah'] ?? null)
                ->first();
            $endAyah = Ayah::where('surah_id', $data['end_surah_id'] ?? null)
                ->where('number_in_surah', $data['end_ayah'] ?? null)
                ->first();

            if (! $startAyah || ! $endAyah) {
                return back()->withErrors(['start_surah_id' => 'حدد بداية ونهاية صحيحة للآيات'])->withInput();
            }

            $data['start_ayah_id'] = $startAyah->id;
            $data['end_ayah_id'] = $endAyah->id;
        }

        if ($type === 'surah' && empty($data['target_surah_id'])) {
            return back()->withErrors(['target_surah_id' => 'اختر سورة'])->withInput();
        }

        if ($type === 'juz' && empty($data['target_juz'])) {
            return back()->withErrors(['target_juz' => 'اختر جزء'])->withInput();
        }

        if ($type === 'page_range' && (empty($data['start_page']) || empty($data['end_page']))) {
            return back()->withErrors(['start_page' => 'حدد نطاق الصفحات'])->withInput();
        }

        // خطة واحدة نشطة في كل وقت: الجديدة توقف السابقة بدل أن تتسابق عليها
        auth()->user()->memorizationPlans()->where('status', 'active')->update(['status' => 'paused']);

        $plan = $service->createPlan(auth()->user(), [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'type' => $type,
            'target_surah_id' => $data['target_surah_id'] ?? null,
            'target_juz' => $data['target_juz'] ?? null,
            'start_page' => $data['start_page'] ?? null,
            'end_page' => $data['end_page'] ?? null,
            'start_ayah_id' => $data['start_ayah_id'] ?? null,
            'end_ayah_id' => $data['end_ayah_id'] ?? null,
            'daily_target_ayahs' => $data['daily_target_ayahs'] ?? 3,
            'weekly_target_sessions' => $data['weekly_target_sessions'] ?? 5,
            'start_date' => $data['start_date'],
        ]);

        return redirect()->route('adult.plan.show', $plan)->with('success', 'تم إنشاء الخطة بنجاح');
    })->name('plan.store');
    Route::get('plan/{plan}', function (MemorizationPlan $plan) {
        abort_unless($plan->user_id === auth()->id(), 403);

        return view('adult.plan.show', [
            'plan' => $plan->load('items.surah'),
        ]);
    })->name('plan.show');
    Route::get('memorize/{planItem}', function (PlanItem $planItem) {
        $planItem->loadMissing('plan', 'surah');

        abort_unless($planItem->plan?->user_id === auth()->id(), 403);

        return view('adult.memorize.show', [
            'planItem' => $planItem,
            'ayahs' => Ayah::where('surah_id', $planItem->surah_id)
                ->whereBetween('number_in_surah', [$planItem->ayah_start, $planItem->ayah_end])
                ->orderBy('number_in_surah')
                ->with('tafsirs')
                ->get(),
            'recitations' => Recitation::active()->get(),
        ]);
    })->name('memorize.show');

    Route::get('recite/{session}', function ($session, Request $request) {
        $planItem = null;
        if ($request->filled('plan_item')) {
            $planItem = PlanItem::with('plan', 'surah')->findOrFail($request->integer('plan_item'));
            abort_unless($planItem->plan->user_id === auth()->id(), 403);
        }

        // فتح المراجعة من صفحة «المراجعة» يحدد آية بعينها
        $reviewAyah = $request->filled('ayah')
            ? Ayah::with('surah')->findOrFail($request->integer('ayah'))
            : null;

        $surah = $planItem?->surah ?? $reviewAyah?->surah ?? Surah::orderBy('number')->first();
        abort_unless($surah, 404);

        $ayahs = $reviewAyah
            ? collect([$reviewAyah])
            : Ayah::where('surah_id', $surah->id)
                ->when($planItem, fn ($q) => $q->whereBetween('number_in_surah', [$planItem->ayah_start, $planItem->ayah_end]))
                ->when(! $planItem, fn ($q) => $q->take(7))
                ->orderBy('number_in_surah')
                ->get();

        return view('adult.recite.show', [
            'surah' => $surah,
            'ayahs' => $ayahs,
            'planItem' => $planItem,
            'recitations' => Recitation::active()->get(),
        ]);
    })->name('recite.show');
    Route::get('review', function () {
        $userId = auth()->id();

        // جدول المراجعات القادمة: أعداد حقيقية من قاعدة البيانات
        $counts = ReviewQueue::where('user_id', $userId)
            ->where('status', 'due')
            ->whereBetween('due_date', [today()->toDateString(), today()->addDays(6)->toDateString()])
            ->selectRaw('DATE(due_date) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $forecast = collect(range(0, 6))->map(function ($offset) use ($counts) {
            $date = today()->addDays($offset);

            return [
                'date' => $date,
                'count' => (int) ($counts[$date->toDateString()] ?? 0),
            ];
        });

        // المستحقة اليوم أولاً ثم القادمة، حتى تقدر تراجع الآيات بدري بدل ما تنتظر موعدها
        $reviews = ReviewQueue::where('user_id', $userId)
            ->where('status', 'due')
            ->with('ayah.surah')
            ->orderBy('due_date')
            ->orderBy('interval_days')
            ->limit(50)
            ->get();

        $dueReviews = $reviews->filter(fn ($review) => $review->due_date->lte(today()))->values();
        $upcomingReviews = $reviews->filter(fn ($review) => $review->due_date->gt(today()))->values();

        return view('adult.review.index', [
            'reviews' => $reviews,
            'dueReviews' => $dueReviews,
            'upcomingReviews' => $upcomingReviews,
            'overdueCount' => ReviewQueue::where('user_id', $userId)->overdue()->count(),
            'completedThisWeek' => ReviewQueue::where('user_id', $userId)
                ->whereNotNull('last_reviewed_at')
                ->where('last_reviewed_at', '>=', now()->startOfWeek())
                ->count(),
            'avgEase' => round((float) (ReviewQueue::where('user_id', $userId)
                ->where('repetitions', '>', 0)
                ->avg('ease_factor') ?? 2.5), 1),
            'forecast' => $forecast,
        ]);
    })->name('review.index');
    Route::get('progress', function () {
        $user = auth()->user();

        $items = PlanItem::whereHas('plan', fn ($q) => $q->where('user_id', $user->id))
            ->with('surah')
            ->get();

        $planProgress = $items->groupBy('surah_id')->map(function ($surahItems) {
            $total = $surahItems->sum('ayahs_count');
            $memorized = $surahItems->where('status', 'done')->sum('ayahs_count');

            return [
                'surah_name' => $surahItems->first()->surah?->name_ar ?? '—',
                'memorized' => $memorized,
                'total' => $total,
                'percent' => $total > 0 ? (int) round($memorized / $total * 100) : 0,
            ];
        })->values();

        $sessions = $user->sessions()->completed()->get();
        $seconds = (int) $sessions->sum('duration_seconds');

        $weakAreas = ReviewQueue::where('user_id', $user->id)
            ->where('status', 'due')
            ->with('ayah.surah')
            ->get()
            ->groupBy(fn ($review) => $review->ayah?->surah_id)
            ->map(function ($reviews) {
                $ayah = $reviews->first()->ayah;

                return [
                    'surah_id' => $ayah?->surah_id,
                    'surah_name' => $ayah?->surah?->name_ar ?? '—',
                    'count' => $reviews->sum('repetitions') ?: $reviews->count(),
                    'ayahs' => $reviews->pluck('ayah.number_in_surah')->filter()->unique()->implode('، '),
                ];
            })->values();

        // نشاط آخر ٧ أيام من الجلسات الحقيقية (لا أرقام عشوائية)
        $activity = collect(range(6, 0))->map(function (int $ago) use ($user) {
            $day = today()->subDays($ago);

            return [
                'date' => $day,
                'count' => $user->sessions()
                    ->whereDate('started_at', $day->toDateString())
                    ->completed()
                    ->count(),
            ];
        });

        return view('adult.progress.index', [
            'activity' => $activity,
            'totalMemorized' => $items->where('status', 'done')->sum('ayahs_count'),
            'totalTime' => intdiv($seconds, 3600).' ساعة '.intdiv($seconds % 3600, 60).' دقيقة',
            'currentStreak' => $user->adultProfile?->current_streak ?? 0,
            'lastSessionAt' => $user->adultProfile?->last_session_at,
            'completedSurahs' => $planProgress->where('percent', 100)->count(),
            'planProgress' => $planProgress,
            'recentSessions' => $user->sessions()->latest('started_at')->limit(10)->get(),
            'weakAreas' => $weakAreas,
        ]);
    })->name('progress.index');
    Route::get('library', fn () => view('adult.library.index', [
        'surahs' => Surah::orderBy('number')->get(),
    ]))->name('library.index');
    Route::get('library/saved', [SavedAyahController::class, 'index'])->name('library.saved');
    Route::post('library/saved', [SavedAyahController::class, 'toggle'])->name('library.saved.toggle');
    Route::get('library/surah/{surah:number}', fn (Surah $surah) => view('adult.library.surah', [
        'surah' => $surah,
        'ayahs' => $surah->ayahs()->with('tafsirs')->orderBy('number_in_surah')->get(),
        'recitations' => Recitation::active()->get(),
        'surahs' => Surah::orderBy('number')->get(),
        'nextSurah' => Surah::where('number', '>', $surah->number)->orderBy('number')->first(),
        'savedAyahIds' => SavedAyah::where('user_id', auth()->id())->pluck('ayah_id')->all(),
    ]))->name('library.surah');
    Route::get('family', [FamilyController::class, 'index'])->name('family.index');
    Route::post('family', [FamilyController::class, 'store'])->name('family.store');
    Route::post('family/{child}/switch', [FamilyController::class, 'switchTo'])->name('family.switch');
    Route::post('family/{child}/plan', [FamilyController::class, 'storePlan'])->name('family.plan.store');
    Route::post('family/{child}/plan/ready', [FamilyController::class, 'storeReadyPlan'])->name('family.plan.ready');
    Route::patch('family/{child}/gender', [FamilyController::class, 'updateGender'])->name('family.gender');
    Route::patch('family/{child}', [FamilyController::class, 'update'])->name('family.update');
    Route::delete('family/{child}', [FamilyController::class, 'destroy'])->name('family.destroy');
    Route::get('settings', fn () => view('adult.settings.index'))->name('settings.index');
});

/*
|--------------------------------------------------------------------------
| Child Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:child'])->prefix('kids')->name('child.')->group(function () {
    Route::get('/', [ChildDashboardController::class, 'index'])->name('dashboard');
    Route::get('task/{planItem}', [TaskController::class, 'show'])->name('task.show');
    Route::post('task/{planItem}/complete', [TaskController::class, 'complete'])->name('task.complete');
    Route::post('task/{planItem}/activity', [TaskController::class, 'activity'])->name('task.activity');
    Route::get('memorize/{planItem}', [TaskController::class, 'memorize'])->name('memorize.show');
    Route::get('recite/{planItem}', [TaskController::class, 'recite'])->name('recite.show');
    Route::post('encouragement/{encouragement}/read', function (Encouragement $encouragement) {
        abort_unless($encouragement->child_id === auth()->id(), 403);

        $encouragement->update(['read_at' => now()]);

        return back()->with('success', 'فرحنا أنك قرأت رسالة ولي أمرك 💛');
    })->name('encouragement.read');

    Route::get('rewards', function () {
        $user = auth()->user();
        $profile = $user->childProfile;

        return view('child.rewards.index', [
            'childProfile' => $profile,
            'levelName' => $profile?->getLevelName() ?? 'بذرة 🌱',
            'levelProgress' => $profile?->getNextLevelProgress() ?? 0,
            'totalStars' => $profile?->total_stars ?? 0,
            'earnedBadges' => $user->achievements()->get(),
            'recentBadges' => $user->achievements()->latest('earned_at')->limit(10)->get(),
        ]);
    })->name('rewards.index');
    Route::get('progress', [ProgressController::class, 'index'])->name('progress.index');
    Route::get('tree', [TreeController::class, 'index'])->name('tree.index');
    Route::get('review', [ReviewController::class, 'index'])->name('review.index');

    Route::get('surahs', function () {
        $surahs = Surah::whereHas('story')
            ->with('story')
            ->orderBy('number')
            ->get();

        $surahs->each(fn (Surah $surah) => $surah->story?->setRelation('surah', $surah));

        return view('child.surahs.index', ['surahs' => $surahs]);
    })->name('surahs.index');

    Route::get('surahs/{surah:number}', function (Surah $surah) {
        $surah->loadMissing('story');
        abort_unless($surah->story, 404);

        $surah->story->setRelation('surah', $surah);

        return view('child.surahs.show', [
            'surah' => $surah,
            'story' => $surah->story,
        ]);
    })->name('surahs.show');

    // رابط عادي (GET) حتى يعمل زر «رجوع إلى حسابي» من كل المتصفحات دون وسيط نموذج
    Route::match(['get', 'post'], 'back-to-family', [FamilyController::class, 'back'])->name('family.back');
});

/*
|--------------------------------------------------------------------------
| Parent Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:parent'])->prefix('parent')->name('parent.')->group(function () {
    Route::get('/', [ParentDashboardController::class, 'index'])->name('dashboard');
    // ورقة التسجيل للعرض فقط: الرفع محصور بالإدارة (انظر مجموعة admin)
    Route::get('recording-sheet', [RecordingSheetController::class, 'index'])->name('recording-sheet');
    Route::get('child/{child}', function (User $child) {
        abort_unless(ParentChild::where('parent_id', auth()->id())
            ->where('child_id', $child->id)
            ->where('status', 'active')
            ->exists(), 403);

        $child->load('childProfile');
        $profile = $child->childProfile;

        $weekSessions = $child->sessions()->where('started_at', '>=', now()->startOfWeek())->completed()->get();
        $activePlan = $child->memorizationPlans()->where('status', 'active')->with('items.surah')->first();

        $surahProgress = $activePlan
            ? $activePlan->items->groupBy('surah_id')->map(function ($items) {
                $surah = $items->first()->surah;
                $done = $items->where('status', 'done')->count();

                return [
                    'surah_name' => $surah?->name_ar ?? '—',
                    'percent' => $items->count() ? (int) round($done / $items->count() * 100) : 0,
                ];
            })->values()
            : collect();

        return view('parent.child.show', [
            'child' => $child,
            'surahs' => Surah::orderBy('number')->get(['id', 'number', 'name_ar', 'ayah_count']),
            'levelName' => $profile?->getLevelName() ?? 'بذرة 🌱',
            'weekSessionsCount' => $weekSessions->count(),
            'weekAyahs' => $weekSessions->sum('ayahs_count'),
            'dueReviews' => ReviewQueue::where('user_id', $child->id)->due()->count(),
            'overdueReviews' => ReviewQueue::where('user_id', $child->id)->overdue()->count(),
            'activePlan' => $activePlan,
            'planProgress' => $activePlan ? $activePlan->getProgressPercent() : 0,
            'surahProgress' => $surahProgress,
            'recentSessions' => $child->sessions()->latest('started_at')->limit(10)->get(),
            'childAchievements' => $child->achievements()->latest('earned_at')->limit(6)->get(),
        ]);
    })->name('child.show');
    Route::get('child/{child}/progress', function (User $child) {
        abort_unless(ParentChild::where('parent_id', auth()->id())
            ->where('child_id', $child->id)
            ->where('status', 'active')
            ->exists(), 403);

        return view('parent.child.progress', compact('child'));
    })->name('child.progress');
    Route::get('child/{child}/sessions', function (User $child) {
        abort_unless(ParentChild::where('parent_id', auth()->id())
            ->where('child_id', $child->id)
            ->where('status', 'active')
            ->exists(), 403);

        return view('parent.child.sessions', compact('child'));
    })->name('child.sessions');
    Route::post('child/{child}/plan', function (User $child, MemorizationService $service) {
        abort_unless(ParentChild::where('parent_id', auth()->id())
            ->where('child_id', $child->id)
            ->where('status', 'active')
            ->exists(), 403);
        abort_unless($child->isChild(), 403);

        $data = request()->validate([
            'target_surah_id' => ['required', 'integer', 'exists:surahs,id'],
            'daily_target_ayahs' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $surah = Surah::findOrFail($data['target_surah_id']);

        $child->memorizationPlans()->where('status', 'active')->update(['status' => 'paused']);

        $service->createPlan($child, [
            'name' => 'خطة '.$surah->name_ar,
            'type' => 'surah',
            'target_surah_id' => $surah->id,
            'daily_target_ayahs' => $data['daily_target_ayahs'],
            'start_date' => now()->toDateString(),
        ]);

        return redirect()->route('parent.child.show', $child)->with('success', 'تم إنشاء خطة '.$surah->name_ar.' لطفلك');
    })->name('child.plan.store');

    Route::post('child/{child}/encourage', [ParentChildController::class, 'encourage'])
        ->name('child.encourage');
    Route::post('child/{child}/credentials', [ParentChildController::class, 'updateCredentials'])
        ->middleware(['throttle:5,1', 'password.confirm'])
        ->name('child.credentials');

    Route::get('children', [ParentChildController::class, 'index'])->name('children.index');
    Route::post('children', [ParentChildController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('children.store');
    Route::post('children/create', [ParentChildController::class, 'createChild'])->name('children.create');
    Route::post('children/{child}/approve', [ParentChildController::class, 'approve'])->name('children.approve');
    Route::post('children/{child}/reject', [ParentChildController::class, 'reject'])->name('children.reject');
    Route::delete('children/{child}', [ParentChildController::class, 'revoke'])->name('children.revoke');
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin', 'admin.2fa'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // الإعدادات الأمنية (المصادقة الثنائية) — متاحة حتى قبل التفعيل الإلزامي
    Route::get('security', [SecurityController::class, 'index'])->name('security.index');
    Route::post('security/2fa', [SecurityController::class, 'enable'])->name('security.enable');
    Route::post('security/2fa/confirm', [SecurityController::class, 'confirm'])->name('security.confirm');
    Route::post('security/2fa/disable', [SecurityController::class, 'disable'])->name('security.disable');
    Route::post('security/2fa/email', [SecurityController::class, 'enableEmail'])->name('security.email');
    Route::post('security/2fa/email/disable', [SecurityController::class, 'disableEmail'])->name('security.email.disable');
    Route::post('security/recovery-codes', [SecurityController::class, 'regenerateRecoveryCodes'])->name('security.recovery');
    Route::resource('users', UserController::class)->except('show');
    // السور والآيات نص قرآني ثابت: للعرض فقط، بلا إضافة أو تعديل أو حذف
    Route::get('surahs', [SurahController::class, 'index'])->name('surahs.index');
    Route::get('surahs/{surah}/ayahs', [SurahController::class, 'ayahs'])->name('surahs.ayahs');
    Route::resource('recitations', RecitationController::class)->except('show');
    Route::get('settings', fn () => view('admin.settings.index'))->name('settings.index');

    // تحديث الموقع على استضافة بلا SSH
    Route::get('system', [SystemController::class, 'index'])->name('system.index');
    Route::post('system/update', [SystemController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('system.update');
    // أصوات الحكايات: الرفع للإدارة فقط، حتى لا يستبدل ولي أمر صوتاً يسمعه كل الأطفال
    Route::get('recording-sheet', [RecordingSheetController::class, 'index'])->name('recording-sheet');
    Route::post('recording-sheet/{surah:number}/{scene}', [RecordingSheetController::class, 'upload'])
        ->whereNumber('scene')
        ->name('recording-sheet.upload');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/students', [ReportController::class, 'students'])->name('reports.students');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('feedback', [AdminFeedbackController::class, 'index'])->name('feedback.index');
    Route::patch('feedback/{feedback}', [AdminFeedbackController::class, 'update'])->name('feedback.update');
});

/*
|--------------------------------------------------------------------------
| Quran API Routes (for frontend)
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Authenticated API Routes (session based, used by the Blade screens)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'throttle:60,1'])->prefix('api')->group(function () {
    Route::prefix('memorize')->name('api.memorize.')->group(function () {
        Route::post('start', [ApiMemorizeController::class, 'start'])->name('start');
        Route::post('ayah-status', [ApiMemorizeController::class, 'updateAyahStatus'])->name('ayah-status');
        Route::post('complete', [ApiMemorizeController::class, 'complete'])->name('complete');
    });

    // تقدّم التسميع والاستماع في السورة: محفوظ على الحساب لا في المتصفح فقط
    Route::get('tasmee-progress/{surah}', [ApiTasmeeProgressController::class, 'show'])->name('api.tasmee.progress.show');
    Route::post('tasmee-progress/{surah}', [ApiTasmeeProgressController::class, 'store'])->name('api.tasmee.progress.store');

    Route::prefix('recite')->name('api.recite.')->group(function () {
        Route::post('start', [ApiReciteController::class, 'start'])->name('start');
        Route::post('rating', [ApiReciteController::class, 'saveRating'])->name('rating');
        Route::post('complete', [ApiReciteController::class, 'complete'])->name('complete');
    });

    Route::prefix('review')->name('api.review.')->group(function () {
        Route::get('due', [ApiReviewController::class, 'due'])->name('due');
        Route::post('complete', [ApiReviewController::class, 'complete'])->name('complete');
        Route::get('stats', [ApiReviewController::class, 'stats'])->name('stats');
    });

    Route::post('plans/{plan}/resume', [ApiPlanController::class, 'resume']);
    Route::post('plans/{plan}/pause', [ApiPlanController::class, 'pause']);
});

Route::middleware('throttle:60,1')->prefix('api/quran')->name('api.quran.')->group(function () {
    Route::get('surahs', fn () => Surah::orderBy('number')->get(['id', 'number', 'name_ar', 'name_en', 'ayah_count', 'page_start', 'page_end', 'juz_start', 'juz_end']))->name('surahs');
    Route::get('surah/{surah:number}', function (Surah $surah) {
        return $surah->load('ayahs', 'audioFiles.recitation');
    })->name('surah');
    Route::get('surah/{surah:number}/audio', function (Surah $surah) {
        // Return audio files grouped by recitation for full surah playback
        $audioFiles = AudioFile::where('surah_id', $surah->id)
            ->whereNull('ayah_id')
            ->with('recitation')
            ->get()
            ->groupBy('recitation.slug')
            ->map(function ($files) {
                return $files->map(function ($f) {
                    return ['url' => $f->file_path, 'duration' => $f->duration_ms];
                });
            });

        return $audioFiles;
    })->name('surah.audio');
    Route::get('ayah/{ayah}', fn (Ayah $ayah) => $ayah->load('surah', 'audioFiles.recitation'))->name('ayah');
    Route::get('juz/{juz}', fn ($juz) => Ayah::where('juz_number', $juz)->with('surah')->get())->name('juz');
    Route::get('page/{page}', fn ($page) => Ayah::where('page_number', $page)->with('surah')->get())->name('page');
    Route::get('recitations', fn () => Recitation::active()->get())->name('recitations');
    Route::get('audio/{ayah}/{recitation?}', function (Ayah $ayah, $recitation = null) {
        // تلاوة غير معروفة (أو قيمة قديمة محفوظة) ترجع للتلاوة الافتراضية بدل الرد فارغاً
        $recitationModel = $recitation
            ? Recitation::where('slug', $recitation)->first()
            : null;

        $recitationModel ??= Recitation::where('is_default', true)->first()
            ?? Recitation::orderBy('id')->first();

        $audio = $recitationModel
            ? $ayah->audioFiles()->where('recitation_id', $recitationModel->id)->first()
            : null;

        if (! $audio) {
            return response()->json(['error' => 'Audio file not found'], 404);
        }

        return $audio;
    })->name('audio');
});
