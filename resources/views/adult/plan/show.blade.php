<x-layouts.adult>
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('adult.plan.index') }}" class="p-2 text-rosookh-textMuted hover:text-rosookh-primary transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                </a>
                <div>
                    <h1 class="text-2xl font-heading text-rosookh-primary">{{ $plan->name }}</h1>
                    <p class="text-rosookh-textMuted">{{ $plan->description ?: 'تفاصيل خطة الحفظ' }}</p>
                </div>
            </div>
            <span class="px-3 py-1 text-sm font-medium rounded-full
                @if($plan->status === 'active') badge badge-success
                @elseif($plan->status === 'completed') badge badge-info
                @elseif($plan->status === 'paused') badge badge-warning
                @else badge @endif">
                {{ $plan->status === 'active' ? 'نشطة' : ($plan->status === 'completed' ? 'مكتملة' : ($plan->status === 'paused' ? 'موقوفة' : 'متروكة')) }}
            </span>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="card p-5">
                <p class="text-sm text-rosookh-textMuted">التقدم</p>
                <p class="text-2xl font-bold text-rosookh-text">{{ $plan->getProgressPercent() }}%</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-rosookh-textMuted">الآيات المحفوظة</p>
                <p class="text-2xl font-bold text-rosookh-text">{{ $plan->getCompletedAyahsCount() }}</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-rosookh-textMuted">إجمالي الآيات</p>
                <p class="text-2xl font-bold text-rosookh-text">{{ $plan->getTotalAyahsCount() }}</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-rosookh-textMuted">الهدف اليومي</p>
                <p class="text-2xl font-bold text-rosookh-text">{{ $plan->daily_target_ayahs }}</p>
            </div>
        </div>

        <div class="card p-6">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-heading text-lg text-rosookh-text">خط سير الخطة</h2>
                <span class="text-sm text-rosookh-textMuted">{{ $plan->items->count() }} مهمة</span>
            </div>
            <div class="w-full h-3 bg-rosookh-border rounded-full overflow-hidden">
                <div class="h-full bg-rosookh-primary rounded-full" style="width: {{ $plan->getProgressPercent() }}%"></div>
            </div>
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-6 text-sm">
                <div>
                    <dt class="text-rosookh-textMuted">تاريخ البدء</dt>
                    <dd class="font-medium text-rosookh-text">{{ $plan->start_date?->format('Y/m/d') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-rosookh-textMuted">الانتهاء المتوقع</dt>
                    <dd class="font-medium text-rosookh-text">{{ $plan->target_end_date?->format('Y/m/d') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-rosookh-textMuted">جلسات أسبوعية</dt>
                    <dd class="font-medium text-rosookh-text">{{ $plan->weekly_target_sessions }}</dd>
                </div>
            </dl>
        </div>

        <div class="card overflow-hidden">
            <div class="px-6 py-4 border-b border-rosookh-border">
                <h2 class="font-heading text-lg text-rosookh-text">المهام</h2>
            </div>
            <div class="divide-y divide-rosookh-border">
                @forelse ($plan->items->sortBy('order_index') as $item)
                    <div class="px-6 py-4 flex items-center justify-between gap-4">
                        <div>
                            <p class="font-medium text-rosookh-text">
                                {{ $item->surah?->name_ar ?? '—' }} • الآيات {{ $item->ayah_start }}–{{ $item->ayah_end }}
                            </p>
                            <p class="text-sm text-rosookh-textMuted">
                                {{ $item->target_date?->format('Y/m/d') }} • {{ $item->ayahs_count }} آية
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="px-2 py-1 text-xs font-medium rounded-full
                                @if($item->status === 'done') badge badge-success
                                @elseif($item->status === 'in_progress') badge badge-info
                                @elseif($item->status === 'needs_review') badge badge-warning
                                @else badge @endif">
                                {{ $item->status === 'done' ? 'مكتملة' : ($item->status === 'in_progress' ? 'جارية' : ($item->status === 'needs_review' ? 'تحتاج مراجعة' : 'قادمة')) }}
                            </span>
                            @if ($item->status !== 'done')
                                <a href="{{ route('adult.memorize.show', $item) }}" class="btn-sm btn-outline">بدء</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center text-rosookh-textMuted">
                        لا توجد مهام في هذه الخطة بعد
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.adult>
