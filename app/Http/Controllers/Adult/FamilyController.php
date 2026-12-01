<?php

namespace App\Http\Controllers\Adult;

use App\Http\Controllers\Controller;
use App\Models\ParentChild;
use App\Models\Profile;
use App\Models\Surah;
use App\Models\User;
use App\Services\ChildAccountService;
use App\Services\MemorizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FamilyController extends Controller
{
    public function index(): View
    {
        $children = Auth::user()->children()
            ->wherePivot('status', 'active')
            ->with([
                'childProfile',
                'profile',
                'memorizationPlans' => fn ($query) => $query->where('status', 'active')->with('items'),
            ])
            ->orderBy('users.id')
            ->get();

        $surahs = Surah::orderBy('number')->get(['id', 'number', 'name_ar', 'ayah_count']);

        $readyPlans = collect(config('ready_plans', []))->map(function ($ready, $key) {
            $ayahs = Surah::whereIn('number', $ready['surahs'])->sum('ayah_count');
            $days = $ayahs > 0 ? (int) ceil($ayahs / max(1, $ready['daily_ayahs'])) : 0;

            return array_merge($ready, [
                'key' => $key,
                'ayahs' => (int) $ayahs,
                'days' => $days,
            ]);
        })->values();

        return view('adult.family.index', compact('children', 'surahs', 'readyPlans'));
    }

    /**
     * Create the daily tasks of a child by starting a memorization plan for him.
     */
    public function storePlan(Request $request, User $child, MemorizationService $service): RedirectResponse
    {
        abort_unless($this->isLinked($child), 403);

        $data = $request->validate([
            'target_surah_id' => ['required', 'integer', 'exists:surahs,id'],
            'daily_target_ayahs' => ['nullable', 'integer', 'min:1', 'max:60'],
            'duration_days' => ['nullable', 'integer', 'in:7,14,30'],
        ], [], [
            'target_surah_id' => 'السورة',
            'daily_target_ayahs' => 'عدد الآيات اليومية',
            'duration_days' => 'المدة',
        ]);

        $surah = Surah::findOrFail($data['target_surah_id']);

        $duration = isset($data['duration_days']) ? (int) $data['duration_days'] : null;
        $daily = $duration
            ? max(1, (int) ceil($surah->ayah_count / $duration))
            : (int) ($data['daily_target_ayahs'] ?? 3);

        $child->memorizationPlans()->where('status', 'active')->update(['status' => 'paused']);

        $plan = $service->createPlan($child, [
            'name' => 'خطة '.$surah->name_ar.($duration ? ' — '.$duration.' يوم' : ''),
            'type' => 'surah',
            'target_surah_id' => $surah->id,
            'daily_target_ayahs' => $daily,
            'start_date' => now()->toDateString(),
            'target_end_date' => now()->addDays(max(1, (int) ceil($surah->ayah_count / $daily)) - 1)->toDateString(),
        ]);

        $nickname = $child->childProfile?->nickname ?? $child->name;
        $days = (int) ceil($surah->ayah_count / $daily);

        return redirect()
            ->route('adult.family.index')
            ->with('success', 'صارت لـ'.$nickname.' مهام يومية من سورة '.$surah->name_ar.' — '.$daily.' آيات في اليوم، وتنتهي في '.$days.' يوم. حين يفتح اسمه يجد أول مهمة في صفحته.');
    }

    /**
     * بدء خطة جاهزة مناسبة للأطفال بضغطة واحدة.
     */
    public function storeReadyPlan(Request $request, User $child, MemorizationService $service): RedirectResponse
    {
        abort_unless($this->isLinked($child), 403);

        $data = $request->validate([
            'ready_plan' => ['required', 'string', 'max:50'],
        ], [], ['ready_plan' => 'الخطة الجاهزة']);

        $ready = config('ready_plans.'.$data['ready_plan']);
        abort_unless(is_array($ready), 422);

        $child->memorizationPlans()->where('status', 'active')->update(['status' => 'paused']);

        $plan = $service->createReadyPlan($child, $data['ready_plan'], $ready);

        $nickname = $child->childProfile?->nickname ?? $child->name;
        $days = $plan->target_end_date
            ? (int) now()->startOfDay()->diffInDays($plan->target_end_date->copy()->startOfDay()) + 1
            : $plan->items->count();

        return redirect()
            ->route('adult.family.index')
            ->with('success', 'بدأت لـ'.$nickname.' خطة «'.$ready['name'].'» — '.$plan->items->count().' مهمة في '.$days.' يوم، بمعدل '.$ready['daily_ayahs'].' آيات يومياً.');
    }

    public function store(Request $request, ChildAccountService $childAccounts): RedirectResponse
    {
        $data = $request->validate([
            'nickname' => ['required', 'string', 'max:50'],
            'birth_year' => ['nullable', 'integer', 'min:'.(now()->year - 18), 'max:'.now()->year],
            'gender' => ['nullable', 'in:male,female'],
        ], [], [
            'nickname' => 'اسم الطفل',
            'birth_year' => 'سنة الميلاد',
            'gender' => 'جنس الطفل',
        ]);

        $child = $childAccounts->create(Auth::user(), [
            'nickname' => $data['nickname'],
            'birth_year' => (int) ($data['birth_year'] ?? now()->year - 9),
            'relationship' => 'guardian',
            'gender' => $data['gender'] ?? null,
        ]);

        return redirect()
            ->route('adult.family.index')
            ->with('success', 'أُضيف '.($child->childProfile?->nickname ?? $child->name).' — اضغط «ابدأ باسمه» ليسمّع من نفس الجهاز.');
    }

    public function switchTo(User $child): RedirectResponse
    {
        abort_unless($this->isLinked($child), 403);
        abort_unless($child->is_active, 403);

        $owner = Auth::user();

        session(['family.owner_id' => $owner->id]);
        Auth::login($child);
        request()->session()->regenerate();

        return redirect()->route('child.dashboard');
    }

    public function back(Request $request): RedirectResponse
    {
        $ownerId = $request->session()->get('family.owner_id');
        abort_unless($ownerId, 403);

        $owner = User::findOrFail($ownerId);
        abort_unless($owner->isAdult() || $owner->isAdmin(), 403);

        $request->session()->forget('family.owner_id');
        Auth::login($owner);
        $request->session()->regenerate();

        return redirect()->route('adult.family.index');
    }

    public function destroy(User $child): RedirectResponse
    {
        $link = ParentChild::where('parent_id', Auth::id())
            ->where('child_id', $child->id)
            ->firstOrFail();

        $link->update([
            'status' => 'revoked',
            'revoked_at' => now(),
        ]);

        return redirect()
            ->route('adult.family.index')
            ->with('success', 'أُزيل '.($child->childProfile?->nickname ?? $child->name).' من العائلة. حسابه وتقدمه محفوظان.');
    }

    /**
     * تعديل اسم الطفل أو سنة ميلاده بعد إضافته.
     */
    public function update(Request $request, User $child): RedirectResponse
    {
        abort_unless($this->isLinked($child), 403);

        $data = $request->validate([
            'nickname' => ['required', 'string', 'max:50'],
            'birth_year' => ['nullable', 'integer', 'min:'.(now()->year - 18), 'max:'.now()->year],
        ], [], [
            'nickname' => 'اسم الطفل',
            'birth_year' => 'سنة الميلاد',
        ]);

        $attributes = ['nickname' => $data['nickname']];

        // ترك سنة الميلاد فارغة لا يمحو العمر المحفوظ، فقط لا يغيّره.
        if (! empty($data['birth_year'])) {
            $attributes['birth_year'] = (int) $data['birth_year'];
        }

        $child->childProfile()->updateOrCreate(['user_id' => $child->id], $attributes);

        if ($child->name !== $data['nickname']) {
            $child->update(['name' => $data['nickname']]);
        }

        return back()->with('success', 'تم تحديث بيانات '.$data['nickname'].'.');
    }

    /**
     * تحديد/تغيير جنس الطفل حتى تُخاطبه الواجهة والأصوات بالصيغة المناسبة.
     */
    public function updateGender(Request $request, User $child): RedirectResponse
    {
        abort_unless($this->isLinked($child), 403);

        $data = $request->validate([
            'gender' => ['required', 'in:male,female'],
        ], [], [
            'gender' => 'جنس الطفل',
        ]);

        Profile::updateOrCreate(['user_id' => $child->id], ['gender' => $data['gender']]);

        return back()->with('success', 'تم تحديث جنس '.($child->childProfile?->nickname ?? $child->name).'.');
    }

    private function isLinked(User $child): bool
    {
        return $child->isChild() && ParentChild::where('parent_id', Auth::id())
            ->where('child_id', $child->id)
            ->where('status', 'active')
            ->exists();
    }
}
