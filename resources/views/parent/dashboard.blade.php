<x-layouts.parent title="متابعة الأبناء">
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <span class="eyebrow">متابعة هادئة</span>
                <h1 class="page-title mt-2">أبناؤك هذا الأسبوع</h1>
                <p class="lede text-sm mt-2">{{ $childrenData->count() }} {{ $childrenData->count() === 1 ? 'حساب مرتبط' : 'حسابات مرتبطة' }}</p>
            </div>
            <a href="{{ route('parent.children.index') }}" class="btn btn-primary">إضافة/إدارة ربط</a>
        </div>

        @if ($pendingInvitations->count() > 0)
            <div class="card p-5 border-rosookh-primary/30">
                <h3 class="font-heading text-base text-rosookh-text mb-3">دعوات معلقة</h3>
                <div class="space-y-2">
                    @foreach ($pendingInvitations as $invitation)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40">
                            <div>
                                <p class="text-sm text-rosookh-text">{{ $invitation->child->name }}</p>
                                <p class="text-xs text-rosookh-textMuted">بانتظار الموافقة منذ {{ $invitation->pivot->created_at->diffForHumans() }}</p>
                            </div>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('parent.children.approve', $invitation) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">موافقة</button>
                                </form>
                                <form method="POST" action="{{ route('parent.children.reject', $invitation) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary btn-sm">رفض</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach ($childrenData as $data)
                <div class="card overflow-hidden">
                    <div class="p-5 border-b border-rosookh-border flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-12 h-12 rounded-full bg-rosookh-surface2 border border-rosookh-border flex items-center justify-center text-xl shrink-0">
                                {{ $data['child']->childProfile->avatar_id ?? '🌱' }}
                            </span>
                            <div class="min-w-0">
                                <h3 class="font-heading text-base text-rosookh-text truncate">{{ $data['child']->childProfile->nickname ?? $data['child']->name }}</h3>
                                <p class="text-xs text-rosookh-textMuted">{{ $data['profile']?->getAge() ?? '؟' }} سنوات • {{ $data['levelName'] }}</p>
                            </div>
                        </div>
                        <a href="{{ route('parent.child.show', $data['child']) }}" class="text-xs text-rosookh-primary hover:underline shrink-0">تفصيل</a>
                    </div>

                    @if ($data['activePlan'])
                        <div class="px-5 py-4 border-b border-rosookh-border">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm text-rosookh-text">{{ $data['activePlan']->name }}</span>
                                <span class="text-sm font-bold text-rosookh-primary">{{ $data['planProgress'] }}٪</span>
                            </div>
                            <div class="progress"><div class="progress-bar" style="width: {{ $data['planProgress'] }}%"></div></div>
                        </div>
                    @endif

                    <div class="p-5 space-y-3">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="p-3 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40">
                                <p class="text-[0.7rem] text-rosookh-textMuted">جلسات اليوم</p>
                                <p class="text-lg font-bold text-rosookh-text">{{ $data['todaySessionsCount'] }}</p>
                            </div>
                            <div class="p-3 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40">
                                <p class="text-[0.7rem] text-rosookh-textMuted">آيات اليوم</p>
                                <p class="text-lg font-bold text-rosookh-text">{{ $data['todayAyahs'] }}</p>
                            </div>
                            <div class="p-3 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40">
                                <p class="text-[0.7rem] text-rosookh-textMuted">هذا الأسبوع</p>
                                <p class="text-lg font-bold text-rosookh-text">{{ $data['weekSessionsCount'] }} جلسة</p>
                            </div>
                            <div class="p-3 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40">
                                <p class="text-[0.7rem] text-rosookh-textMuted">آيات الأسبوع</p>
                                <p class="text-lg font-bold text-rosookh-text">{{ $data['weekAyahs'] }}</p>
                            </div>
                        </div>

                        @if ($data['overdueReviews'] > 0 || $data['dueReviews'] > 0)
                            <div class="p-3 rounded-xl border {{ $data['overdueReviews'] > 0 ? 'border-rosookh-blush/35 bg-rosookh-blush/10' : 'border-rosookh-primary/30 bg-rosookh-primary/10' }}">
                                <p class="text-xs {{ $data['overdueReviews'] > 0 ? 'text-rosookh-blush' : 'text-rosookh-primary' }}">
                                    @if ($data['overdueReviews'] > 0)
                                        {{ $data['overdueReviews'] }} مراجعة متأخرة
                                    @else
                                        {{ $data['dueReviews'] }} مراجعة مستحقة
                                    @endif
                                </p>
                            </div>
                        @endif

                        <div class="flex items-center justify-between pt-2 border-t border-rosookh-border">
                            <span class="text-xs text-rosookh-textMuted">{{ $data['currentStreak'] }} يوم متواصل</span>
                            <span class="chip !text-[0.68rem] !py-1">{{ $data['levelName'] }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($childrenData->count() === 0)
            <div class="card p-12 text-center">
                <h3 class="font-heading text-lg text-rosookh-text">لا توجد حسابات مرتبطة</h3>
                <p class="lede text-sm mt-2">ابدأ بربط حساب ابنك أو ابنتك لمتابعة تقدمهم.</p>
                <a href="{{ route('parent.children.index') }}" class="btn btn-primary mt-5">إضافة ابن/ابنة</a>
            </div>
        @endif
    </div>
</x-layouts.parent>
