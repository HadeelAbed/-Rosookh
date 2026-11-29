<x-layouts.child>
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="card p-6 text-center">
            <span class="text-5xl block mb-2">🚀</span>
            <h1 class="text-2xl font-heading text-rosookh-primary">تقدّمي</h1>
            <p class="text-rosookh-textMuted mt-1">{{ $levelName }}</p>
            <div class="mt-3 max-w-xs mx-auto">
                <div class="progress"><div class="progress-bar" style="width: {{ $levelProgress }}%"></div></div>
                <p class="text-xs text-rosookh-textMuted mt-1">{{ $levelProgress }}٪ إلى المستوى التالي</p>
            </div>
            <a href="{{ route('child.tree.index') }}" class="btn btn-secondary btn-sm mt-4">🌳 شاهد مراحل شجرتك</a>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="card p-4 text-center">
                <p class="text-3xl font-bold text-rosookh-primary">{{ $totalStars }}</p>
                <p class="text-xs text-rosookh-textMuted mt-1">نجومي ⭐</p>
            </div>
            <div class="card p-4 text-center">
                <p class="text-3xl font-bold text-child-sky">{{ $profile?->current_streak ?? 0 }}</p>
                <p class="text-xs text-rosookh-textMuted mt-1">أيام متتالية 🔥</p>
            </div>
            <div class="card p-4 text-center">
                <p class="text-3xl font-bold text-rosookh-primary">{{ $completedAyahs }}</p>
                <p class="text-xs text-rosookh-textMuted mt-1">آيات سمّعتها ✓</p>
            </div>
            <div class="card p-4 text-center">
                <p class="text-3xl font-bold text-rosookh-leaf">{{ $weekSessions->count() }}</p>
                <p class="text-xs text-rosookh-textMuted mt-1">جلسات الأسبوع</p>
            </div>
        </div>

        {{-- خطتي الحالية --}}
        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">خطتي الحالية</h2>

            @if ($plan)
                <div class="rounded-2xl border border-rosookh-primary/25 bg-rosookh-primary/5 p-5">
                    <div class="flex items-center justify-between gap-3 mb-2">
                        <p class="font-medium text-rosookh-text">{{ $plan->name }}</p>
                        <span class="chip">{{ round($planProgress) }}٪</span>
                    </div>
                    <div class="progress mb-3"><div class="progress-bar" style="width: {{ $planProgress }}%"></div></div>

                    @if ($nextTask)
                        <p class="text-sm text-rosookh-textMuted mb-3">
                            المهمة القادمة: {{ $nextTask->surah?->name_ar }} — الآيات {{ $nextTask->ayah_start }}–{{ $nextTask->ayah_end }}
                        </p>
                        <a href="{{ route('child.task.show', $nextTask) }}" class="btn btn-primary btn-sm">هيا نكمل</a>
                    @else
                        <div class="rounded-xl border border-rosookh-primary/25 bg-rosookh-secondary p-4 text-center">
                            <p class="text-sm text-rosookh-sage">أكملت هذه الخطة بالكامل 🎉 وأنت الآن «{{ $levelName }}»</p>
                            <a href="{{ route('child.tree.index') }}" class="btn btn-primary btn-sm mt-2">شاهد شجرتك 🌳</a>
                        </div>
                    @endif
                </div>
            @else
                <div class="text-center py-6">
                    <p class="text-rosookh-textMuted">لا خطة حالياً — اطلب من ولي أمرك خطة جديدة.</p>
                    <a href="{{ route('child.tree.index') }}" class="btn btn-secondary btn-sm mt-2">شاهد شجرتك 🌳</a>
                </div>
            @endif
        </div>

        {{-- ما أنجزته اليوم --}}
        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">أنجزت اليوم 🎉</h2>

            @if ($doneToday->isEmpty() && $todayActivity->isEmpty())
                <p class="text-center text-rosookh-textMuted py-6">لم تُسجَّل أنشطة اليوم بعد — ابدأ مهمتك 🌱</p>
            @else
                <div class="space-y-2">
                    @foreach ($doneToday as $done)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-rosookh-leaf/10 border border-rosookh-leaf/25">
                            <div>
                                <p class="text-sm font-semibold text-rosookh-text">🎤 {{ $done->surah?->name_ar ?? '—' }}</p>
                                <p class="text-xs text-rosookh-textMuted">سمّعت الآيات {{ $done->ayah_start }}–{{ $done->ayah_end }} · {{ $done->ayahs_count }} آية</p>
                            </div>
                            <span class="text-rosookh-leaf font-bold">✓</span>
                        </div>
                    @endforeach

                    {{-- جلسات الاستماع والقراءة --}}
                    @foreach ($todayActivity as $activity)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-rosookh-secondary/40 border border-rosookh-border">
                            <div>
                                <p class="text-sm font-semibold text-rosookh-text">
                                    {{ $activity['type'] === 'listen' ? '🎧 استمعت إلى' : '📖 قرأت' }} {{ $activity['surah'] }}
                                </p>
                                <p class="text-xs text-rosookh-textMuted">الآيات {{ $activity['range'] }} · {{ $activity['ayahs'] }} آية</p>
                            </div>
                            <span class="text-rosookh-primary font-bold">✓</span>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap gap-2 mt-4 text-xs">
                    <span class="chip">🎧 {{ $listenedToday }} آية استماع اليوم</span>
                    <span class="chip">📖 {{ $readToday }} آية قراءة اليوم</span>
                    @if ($dueReviews > 0)
                        <a href="{{ route('child.review.index') }}" class="chip hover:border-rosookh-primary/60">🔁 {{ $dueReviews }} آية تحتاج مراجعة</a>
                    @endif
                </div>
            @endif
        </div>

        {{-- آياتي المحفوظة --}}
        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">آياتي المحفوظة</h2>
            @forelse ($savedAyahs as $row)
                <div class="flex items-center justify-between p-3 bg-rosookh-secondary/40 rounded-xl mb-2">
                    <span class="font-medium text-rosookh-text">{{ $row['surah'] }}</span>
                    <span class="text-sm text-rosookh-primary font-bold">{{ $row['ayahs'] }} آية</span>
                </div>
            @empty
                <p class="text-center text-rosookh-textMuted py-8">لم تحفظ آيات بعد، ابدأ مهمتك اليوم! 🌱</p>
            @endforelse
        </div>
    </div>
</x-layouts.child>
