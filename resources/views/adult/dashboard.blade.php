<x-layouts.adult title="لوحتي">
    <div class="space-y-6">
        {{-- ترحيب --}}
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <span class="eyebrow">مساحة اليوم</span>
                <h1 class="page-title mt-2">السلام عليكم، {{ Auth::user()->name }}</h1>
                <p class="lede text-sm mt-2">
                    {{ $activePlan ? 'خطتك الحالية: ' . $activePlan->name : 'لا توجد خطة نشطة بعد — ابدأ بخطوة صغيرة.' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($nextItem)
                    <a href="{{ route('adult.memorize.show', $nextItem) }}" class="btn btn-primary">
                        متابعة الحفظ
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7-7l-7 7 7 7"/></svg>
                    </a>
                @else
                    <a href="{{ route('adult.plan.create') }}" class="btn btn-primary">إنشاء خطة جديدة</a>
                @endif
                <a href="{{ route('adult.review.index') }}" class="btn btn-secondary">المراجعة</a>
            </div>
        </div>

        {{-- أرقام --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="stat-card">
                <p class="stat-label">آيات اليوم</p>
                <p class="stat-value">{{ $todayAyahs }}</p>
                <p class="stat-note">ورد اليوم</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">وقت اليوم</p>
                <p class="stat-value">{{ $todayDuration ? floor($todayDuration/60) . ':' . str_pad($todayDuration%60, 2, '0', STR_PAD_LEFT) : '٠:٠٠' }}</p>
                <p class="stat-note">دقائق الحفظ والمراجعة</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">السلسلة</p>
                <p class="stat-value">{{ $currentStreak }} <span class="text-sm font-normal text-rosookh-sage">يوم</span></p>
                <p class="stat-note">ثبات بلا استعجال</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">آيات هذا الأسبوع</p>
                <p class="stat-value">{{ $weekAyahs }}</p>
                <p class="stat-note">تراكم أسبوعي</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                {{-- الخطة --}}
                @if ($activePlan)
                    <div class="card p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="text-xs text-rosookh-textMuted">خطتي</p>
                                <h2 class="font-heading text-lg text-rosookh-text">{{ $activePlan->name }}</h2>
                            </div>
                            <span class="chip">{{ $activePlan->getProgressPercent() }}٪</span>
                        </div>

                        <div class="progress"><div class="progress-bar" style="width: {{ $activePlan->getProgressPercent() }}%"></div></div>

                        <div class="mt-3 flex items-center justify-between text-sm text-rosookh-textMuted">
                            <span>{{ $activePlan->getCompletedAyahsCount() }} من {{ $activePlan->getTotalAyahsCount() }} آية</span>
                            <span>{{ $activePlan->items()->where('status', 'pending')->count() }} مهام متبقية</span>
                        </div>

                        @if ($nextItem)
                            <a href="{{ route('adult.memorize.show', $nextItem) }}" class="mt-4 flex items-center justify-between gap-3 p-4 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/50 hover:border-rosookh-primary/40 transition-colors">
                                <div>
                                    <p class="text-xs text-rosookh-textMuted mb-1">المهمة التالية</p>
                                    <p class="text-sm text-rosookh-text">{{ $nextItem->surah->name_ar }} — الآيات {{ $nextItem->ayah_start }} إلى {{ $nextItem->ayah_end }}</p>
                                </div>
                                <svg class="w-5 h-5 text-rosookh-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            </a>
                        @endif
                    </div>
                @else
                    <div class="card p-8 text-center">
                        <div class="w-12 h-12 mx-auto mb-4 rounded-xl bg-rosookh-surface2 border border-rosookh-border flex items-center justify-center text-rosookh-primary">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        </div>
                        <h3 class="font-heading text-lg text-rosookh-text">لا توجد خطة نشطة</h3>
                        <p class="lede text-sm mt-1">ابدأ رحلتك بإنشاء خطة حفظ جديدة.</p>
                        <a href="{{ route('adult.plan.create') }}" class="btn btn-primary mt-5">إنشاء خطة</a>
                    </div>
                @endif

                {{-- جلسات اليوم --}}
                <div class="card p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-heading text-lg text-rosookh-text">جلسات اليوم</h2>
                        <a href="{{ route('adult.progress.index') }}" class="text-sm text-rosookh-primary hover:underline">عرض الكل</a>
                    </div>

                    @if ($todaySessions->count() > 0)
                        <div class="space-y-2.5">
                            @foreach ($todaySessions as $session)
                                <div class="flex items-center justify-between p-3 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40">
                                    <div class="flex items-center gap-3">
                                        <span class="chip !text-[0.7rem] !py-1">
                                            {{ $session->type === 'memorize' ? 'حفظ' : ($session->type === 'recite' ? 'تسميع' : ($session->type === 'review' ? 'مراجعة' : 'استماع')) }}
                                        </span>
                                        <div>
                                            <p class="text-sm text-rosookh-text">{{ $session->plan ? $session->plan->name : 'جلسة حرة' }}</p>
                                            <p class="text-xs text-rosookh-textMuted">{{ $session->ayahs_count }} آية • {{ $session->getDurationFormatted() }}</p>
                                        </div>
                                    </div>
                                    <span class="text-xs text-rosookh-textMuted">{{ $session->started_at->format('H:i') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-8">
                            <p class="text-sm text-rosookh-textMuted">لا جلسات اليوم بعد.</p>
                            @if ($nextItem)
                                <a href="{{ route('adult.memorize.show', $nextItem) }}" class="btn btn-primary btn-sm mt-4">ابدأ أول جلسة</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- العمود الجانبي --}}
            <div class="space-y-6">
                <div class="card p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-heading text-lg text-rosookh-text">المراجعة المستحقة</h2>
                        <a href="{{ route('adult.review.index') }}" class="text-xs text-rosookh-primary hover:underline">{{ $overdueCount + $dueReviews->count() }} عنصر</a>
                    </div>

                    @if ($dueReviews->count() > 0)
                        <div class="space-y-2 max-h-72 overflow-y-auto">
                            @foreach ($dueReviews as $review)
                                <div class="flex items-center justify-between gap-2 p-3 rounded-xl border {{ $review->isOverdue() ? 'border-rosookh-blush/40 bg-rosookh-blush/10' : 'border-rosookh-border bg-rosookh-bgDeep/40' }}">
                                    <div class="min-w-0">
                                        <p class="text-sm text-rosookh-text truncate">{{ $review->ayah->surah->name_ar }}:{{ $review->ayah->number_in_surah }}</p>
                                        <p class="text-[0.7rem] text-rosookh-textMuted">تكرار {{ $review->repetitions }} • سهولة {{ $review->ease_factor }}</p>
                                    </div>
                                    <a href="{{ route('adult.recite.show', ['session' => 'review', 'ayah' => $review->ayah_id]) }}" class="btn btn-secondary btn-sm shrink-0">مراجعة</a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-center text-sm text-rosookh-textMuted py-4">لا توجد مراجعات مستحقة حالياً.</p>
                    @endif
                </div>

                <div class="card p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-heading text-lg text-rosookh-text">إنجازات حديثة</h2>
                        <a href="#" class="text-xs text-rosookh-primary hover:underline">الكل</a>
                    </div>

                    @if ($recentAchievements->count() > 0)
                        <div class="grid grid-cols-2 gap-2.5">
                            @foreach ($recentAchievements as $achievement)
                                <div class="p-3 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40 text-center">
                                    <span class="text-2xl">{{ $achievement->icon }}</span>
                                    <p class="text-xs text-rosookh-text mt-1 line-clamp-1">{{ $achievement->title }}</p>
                                    <p class="text-[0.7rem] text-rosookh-textMuted">+{{ $achievement->points_awarded }} نقطة</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-center text-sm text-rosookh-textMuted py-4">لا إنجازات بعد — أول آية تحفظها تبدأ السلسلة.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.adult>
