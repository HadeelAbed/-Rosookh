<x-layouts.adult>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-primary">خطط الحفظ</h1>
                <p class="text-rosookh-textMuted">إدارة وإنشاء خطط لحفظ القرآن الكريم</p>
            </div>
            <a href="{{ route('adult.plan.create') }}" class="btn-primary">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                خطة جديدة
            </a>
        </div>

        <!-- Active Plan Highlight -->
        @if ($activePlan = $plans->where('status', 'active')->first())
            <div class="card overflow-hidden border-rosookh-primary/30 bg-gradient-to-l from-rosookh-primary/12 via-rosookh-surface2 to-rosookh-surface p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <p class="eyebrow mb-1">الخطة الجارية</p>
                        <h2 class="text-xl font-heading mb-1 text-rosookh-text">خطة نشطة حالياً</h2>
                        <p class="text-rosookh-sage">{{ $activePlan->name }}</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-center">
                            <p class="text-3xl font-bold text-rosookh-primary">{{ $activePlan->getProgressPercent() }}%</p>
                            <p class="text-xs text-rosookh-textMuted">مكتمل</p>
                        </div>
                        <a href="{{ route('adult.memorize.show', $activePlan->getNextItem()) }}" class="btn btn-primary btn-lg px-6">
                            متابعة الحفظ
                        </a>
                    </div>
                </div>
            </div>
        @endif

        <!-- Plans List -->
        <div class="card overflow-hidden">
            <div class="divide-y divide-rosookh-border">
                @foreach ($plans as $plan)
                    <article class="p-6 hover:bg-rosookh-secondary/30 transition-colors">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-rosookh-primary/10 flex items-center justify-center">
                                    <svg class="w-6 h-6 text-rosookh-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                </div>
                                <div>
                                    <h3 class="font-heading text-lg text-rosookh-text">{{ $plan->name }}</h3>
                                    <p class="text-sm text-rosookh-textMuted">
                                        {{ $plan->targetSurah ? $plan->targetSurah->name_ar : ($plan->target_juz ? "جزء {$plan->target_juz}" : "صفحات {$plan->start_page}–{$plan->end_page}") }}
                                        • {{ $plan->daily_target_ayahs }} آية/يوم
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-4">
                                <!-- Progress -->
                                <div class="hidden md:block w-40">
                                    <div class="flex justify-between text-xs text-rosookh-textMuted mb-1">
                                        <span>التقدم</span>
                                        <span>{{ $plan->getProgressPercent() }}%</span>
                                    </div>
                                    <div class="h-2 bg-rosookh-border rounded-full overflow-hidden">
                                        <div class="h-full bg-rosookh-primary rounded-full" style="width: {{ $plan->getProgressPercent() }}%"></div>
                                    </div>
                                </div>

                                <!-- Status Badge -->
                                <span class="px-3 py-1 text-xs font-medium rounded-full
                                    @if($plan->status === 'active') badge badge-success
                                    @elseif($plan->status === 'completed') badge badge-info
                                    @elseif($plan->status === 'paused') badge badge-warning
                                    @else badge @endif">
                                    {{ $plan->status === 'active' ? 'نشطة' : ($plan->status === 'completed' ? 'مكتملة' : ($plan->status === 'paused' ? 'موقوفة' : 'متروكة')) }}
                                </span>

                                <!-- Actions -->
                                <div class="flex items-center gap-2">
                                    @if ($plan->status === 'active')
                                        <a href="{{ route('adult.memorize.show', $plan->getNextItem()) }}" class="btn-sm btn-primary">
                                            متابعة
                                        </a>
                                    @elseif ($plan->status === 'paused')
                                        <button class="btn-sm btn-success resume-plan" data-plan-id="{{ $plan->id }}">استئناف</button>
                                    @endif
                                    <a href="{{ route('adult.plan.show', $plan) }}" class="btn-sm btn-outline">تفاصيل</a>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($plans->isEmpty())
                <div class="p-12 text-center">
                    <svg class="w-16 h-16 mx-auto text-rosookh-textMuted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                    <h3 class="mt-4 text-lg font-medium text-rosookh-text">لا توجد خطط بعد</h3>
                    <p class="text-rosookh-textMuted mt-1">ابدأ بإنشاء أول خطة لحفظ القرآن</p>
                    <a href="{{ route('adult.plan.create') }}" class="mt-4 inline-block btn-primary">إنشاء خطة</a>
                </div>
            @endif
        </div>
    </div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.resume-plan').forEach(btn => {
        btn.addEventListener('click', async () => {
            const planId = btn.dataset.planId;
            try {
                const response = await fetch(`/api/plans/${planId}/resume`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                if (response.ok) location.reload();
            } catch (err) {
                console.error('Resume error:', err);
            }
        });
    });
});
</script>
@endpush

</x-layouts.adult>
