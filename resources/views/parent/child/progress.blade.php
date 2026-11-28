<x-layouts.parent>
    @php
        $profile = $child->childProfile;
        $plan = $child->memorizationPlans()->where('status', 'active')->with('items.surah')->first();
        $weekSessions = $child->sessions()->where('started_at', '>=', now()->startOfWeek())->completed()->get();
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex items-center gap-4">
            <a href="{{ route('parent.child.show', $child) }}" class="p-2 text-rosookh-textMuted hover:text-parent-purple transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div>
                <h1 class="text-2xl font-heading text-rosookh-primary">تقدم {{ $profile?->nickname ?? $child->name }}</h1>
                <p class="text-rosookh-textMuted">{{ $profile?->getLevelName() ?? 'بذرة 🌱' }}</p>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="card p-4">
                <p class="text-sm text-rosookh-textMuted">جلسات الأسبوع</p>
                <p class="text-2xl font-bold text-rosookh-text">{{ $weekSessions->count() }}</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-rosookh-textMuted">آيات الأسبوع</p>
                <p class="text-2xl font-bold text-rosookh-text">{{ $weekSessions->sum('ayahs_count') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-rosookh-textMuted">النجوم</p>
                <p class="text-2xl font-bold text-rosookh-text">{{ $profile?->total_stars ?? 0 }}</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-rosookh-textMuted">أيام متتالية</p>
                <p class="text-2xl font-bold text-rosookh-text">{{ $profile?->current_streak ?? 0 }}</p>
            </div>
        </div>

        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">الخطة النشطة</h2>
            @if ($plan)
                <div class="flex items-center justify-between mb-2">
                    <span class="font-medium text-rosookh-text">{{ $plan->name }}</span>
                    <span class="text-sm font-bold text-parent-purple">{{ $plan->getProgressPercent() }}%</span>
                </div>
                <div class="w-full h-3 bg-rosookh-border rounded-full overflow-hidden">
                    <div class="h-full bg-parent-purple rounded-full" style="width: {{ $plan->getProgressPercent() }}%"></div>
                </div>
                <p class="text-sm text-rosookh-textMuted mt-2">
                    {{ $plan->getCompletedAyahsCount() }} من {{ $plan->getTotalAyahsCount() }} آية
                </p>
            @else
                <p class="text-rosookh-textMuted">لا توجد خطة نشطة حالياً</p>
            @endif
        </div>
    </div>
</x-layouts.parent>
