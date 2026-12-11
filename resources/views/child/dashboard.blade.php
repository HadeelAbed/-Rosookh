<x-layouts.child>
    <div class="space-y-5">
        {{-- ترحيب --}}
        <div class="card p-6 sm:p-7 flex flex-col sm:flex-row items-center gap-5 text-center sm:text-right">
            <img src="{{ asset('images/mascot.jpg') }}" alt="" class="w-24 h-24 rounded-full object-cover ring-1 ring-rosookh-primary/30 shrink-0"
                 style="-webkit-mask-image: radial-gradient(circle, #000 62%, transparent 80%); mask-image: radial-gradient(circle, #000 62%, transparent 80%);">
            <div class="flex-1">
                <span class="eyebrow">مهمة اليوم</span>
                <h1 class="page-title mt-1">أهلاً {{ Auth::user()->childProfile->nickname ?? 'بطلنا' }}</h1>
                <p class="lede text-sm mt-1">مستواك: <span class="text-rosookh-text font-semibold">{{ $levelName }}</span></p>
                <div class="mt-3 flex items-center gap-3">
                    <div class="progress flex-1"><div class="progress-bar" style="width: {{ $levelProgress }}%"></div></div>
                    <span class="text-xs text-rosookh-primary font-bold">{{ round($levelProgress) }}٪</span>
                </div>
            </div>
        </div>

        {{-- حكايات السور --}}
        <a href="{{ route('child.surahs.index') }}" class="card p-5 flex items-center gap-4 hover:border-rosookh-primary/40 transition-colors">
            <span class="text-4xl">📖</span>
            <div class="flex-1 min-w-0">
                <p class="font-heading text-rosookh-text">حكايات السور</p>
                <p class="text-xs text-rosookh-textMuted mt-0.5">اعرف قصة كل سورة قبل ما تحفظها</p>
            </div>
            <span class="text-rosookh-textMuted">‹</span>
        </a>

        {{-- رسائل ولي الأمر --}}
        @if ($encouragements->isNotEmpty())
            <div class="space-y-3">
                @foreach ($encouragements as $encouragement)
                    <div class="card p-5 border-rosookh-primary/30 bg-rosookh-primary/5">
                        <div class="flex items-start gap-3">
                            <span class="text-2xl">💌</span>
                            <div class="flex-1">
                                <p class="text-xs text-rosookh-textMuted mb-1">رسالة من ولي أمرك</p>
                                <p class="text-sm text-rosookh-text leading-relaxed">{{ $encouragement->message }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('child.encouragement.read', $encouragement) }}" class="mt-3 text-left">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm">شكراً 💛</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- المهمة الحالية --}}
        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">مهمة اليوم</h2>

            @if ($currentTask)
                <div class="rounded-2xl border border-rosookh-primary/25 bg-rosookh-primary/5 p-5">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <span class="chip">{{ $currentTask->surah->name_ar }}</span>
                        <span class="text-xs text-rosookh-textMuted">الآيات {{ $currentTask->ayah_start }}–{{ $currentTask->ayah_end }}</span>
                    </div>
                    <p class="text-sm text-rosookh-sage mb-4">{{ $activePlan->name }}</p>
                    <div class="mb-4">
                        <div class="flex items-center justify-between text-xs text-rosookh-textMuted mb-1.5">
                            <span>تقدّم هذه الخطة</span>
                            <span class="text-rosookh-primary font-bold">{{ round($planProgress) }}٪</span>
                        </div>
                        <div class="progress"><div class="progress-bar" style="width: {{ $planProgress }}%"></div></div>
                    </div>

                    <a href="{{ route('child.task.show', $currentTask) }}" class="btn btn-primary btn-lg w-full">هيا نبدأ</a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mt-4">
                    @foreach ([
                        ['استمع', route('child.task.show', ['planItem' => $currentTask, 'step' => 1]), 'M9 18V6l10-2v12M9 18a3 3 0 11-6 0 3 3 0 016 0zm10-2a3 3 0 11-6 0 3 3 0 016 0z'],
                        ['اقرأ', route('child.task.show', ['planItem' => $currentTask, 'step' => 2]), 'M12 6.25v13m0-13C10.83 5.48 9.25 5 7.5 5S4.17 5.48 3 6.25v13C4.17 18.48 5.75 18 7.5 18s3.33.48 4.5 1.25'],
                        ['سمّع', route('child.task.show', ['planItem' => $currentTask, 'step' => 3]), 'M12 15a3 3 0 003-3V6a3 3 0 10-6 0v6a3 3 0 003 3zm7-3a7 7 0 01-14 0m7 7v4'],
                    ] as [$label, $link, $path])
                        <a href="{{ $link }}" class="flex flex-col items-center gap-2 p-4 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40 text-rosookh-sage hover:border-rosookh-primary/50 hover:text-rosookh-primary transition-colors">
                            <svg class="w-6 h-6 text-rosookh-primary" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                            <span class="text-xs font-semibold">{{ $label }}</span>
                        </a>
                    @endforeach
                </div>
            @elseif ($doneItems > 0)
                <div class="text-center rounded-2xl border-2 border-rosookh-primary/25 bg-rosookh-secondary p-6">
                    <span class="text-5xl block mb-2">🌳</span>
                    <h3 class="font-heading text-xl text-rosookh-primary">أكملت كل خططك! 🎊</h3>
                    <p class="lede text-sm mt-1 leading-relaxed">
                        أنجزت {{ $doneItems }} مهمة، وكبرت شجرتك حتى صارت «{{ $levelName }}».
                        شاهد مراحل شجرتك، واطلب من ولي أمرك رحلة جديدة.
                    </p>
                    <div class="flex flex-wrap justify-center gap-2 mt-4">
                        <a href="{{ route('child.tree.index') }}" class="btn btn-primary btn-sm">شاهد شجرتك 🌳</a>
                        <a href="{{ route('child.progress.index') }}" class="btn btn-secondary btn-sm">تقدّمي</a>
                        <a href="{{ route('child.rewards.index') }}" class="btn btn-secondary btn-sm">مكافآتي</a>
                    </div>
                </div>
            @else
                <div class="text-center py-8">
                    <img src="{{ asset('images/mascot.jpg') }}" alt="" class="w-20 h-20 mx-auto rounded-full object-cover mb-3">
                    <h3 class="font-heading text-lg text-rosookh-text">لا مهام اليوم</h3>
                    <p class="lede text-sm mt-1">لا توجد خطة بعد — اطلب من ولي أمرك أن يبدأ لك خطة حفظ.</p>
                </div>
            @endif
        </div>

        {{-- مراجعة اليوم --}}
        @if ($dueReviews > 0)
            <a href="{{ route('child.review.index') }}" class="card p-5 flex items-center gap-4 border-rosookh-primary/30 bg-rosookh-secondary hover:border-rosookh-primary/60 transition-colors">
                <span class="text-4xl">🔁</span>
                <div class="flex-1 min-w-0">
                    <p class="font-heading text-rosookh-text">عندك {{ $dueReviews }} آية تحتاج مراجعة</p>
                    <p class="text-xs text-rosookh-textMuted mt-0.5">مراجعة قصيرة تثبّت حفظك — تبدأ الآن</p>
                </div>
                <span class="text-rosookh-textMuted">‹</span>
            </a>
        @endif

        {{-- ما أنجزته اليوم --}}
        @if ($todayCompleted->isNotEmpty() || $todayActivity->isNotEmpty())
            <div class="card p-6">
                <h2 class="font-heading text-lg text-rosookh-text mb-4">أنجزت اليوم 🎉</h2>
                <div class="space-y-2">
                    @foreach ($todayCompleted as $done)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-rosookh-leaf/10 border border-rosookh-leaf/25">
                            <div>
                                <p class="text-sm font-semibold text-rosookh-text">🎤 {{ $done->surah?->name_ar ?? '—' }}</p>
                                <p class="text-xs text-rosookh-textMuted">سمّعت الآيات {{ $done->ayah_start }}–{{ $done->ayah_end }} · {{ $done->ayahs_count }} آية</p>
                            </div>
                            <span class="text-rosookh-leaf font-bold text-lg">✓</span>
                        </div>
                    @endforeach
                    @foreach ($todayActivity as $activity)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-rosookh-secondary/40 border border-rosookh-border">
                            <div>
                                <p class="text-sm font-semibold text-rosookh-text">
                                    {{ $activity['type'] === 'listen' ? '🎧 استمعت إلى' : '📖 قرأت' }} {{ $activity['surah'] }}
                                </p>
                                <p class="text-xs text-rosookh-textMuted">الآيات {{ $activity['range'] }} · {{ $activity['ayahs'] }} آية</p>
                            </div>
                            <span class="text-rosookh-primary font-bold text-lg">✓</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- أرقام --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <div class="stat-card text-center">
                <p class="stat-value">{{ $currentStreak }}</p>
                <p class="stat-note">أيام متتالية</p>
            </div>
            <div class="stat-card text-center">
                <p class="stat-value">{{ $totalStars }}</p>
                <p class="stat-note">نجومك</p>
            </div>
            <div class="stat-card text-center">
                <p class="stat-value">{{ $todaySessions->count() }}</p>
                <p class="stat-note">جلسات اليوم</p>
            </div>
        </div>

        {{-- شجرتي --}}
        <a href="{{ route('child.tree.index') }}" class="card p-5 flex items-center gap-4 hover:border-rosookh-primary/40 transition-colors">
            <span class="text-4xl">{{ config('gamification.child_tree_stages.' . ($currentLevel ?? 1) . '.emoji', '🌱') }}</span>
            <div class="flex-1 min-w-0">
                <p class="font-heading text-rosookh-text">شجرتي</p>
                <p class="text-xs text-rosookh-textMuted mt-0.5">كل مهمة تجعلها تكبر — شاهد المراحل القادمة</p>
            </div>
            <span class="text-rosookh-textMuted">‹</span>
        </a>

        {{-- الملصقات --}}
        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">ملصقاتك الحديثة</h2>

            @if ($recentBadges->count() > 0)
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach ($recentBadges as $badge)
                        <div class="p-4 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40 text-center">
                            <span class="text-2xl block mb-1.5">{{ $badge->icon }}</span>
                            <p class="text-xs text-rosookh-text line-clamp-1">{{ $badge->title }}</p>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-center text-sm text-rosookh-textMuted py-6">ابدأ مهامك لتحصل على أول ملصق.</p>
            @endif
        </div>

        {{-- رسالة الرفيق --}}
        <div class="card p-6 text-center">
            <p class="quran-text text-lg text-rosookh-text">وَرَتِّلِ الْقُرْآنَ تَرْتِيلًا</p>
            <p class="text-xs text-rosookh-textMuted mt-2">صديقك الصغير يشجعك دائماً</p>
        </div>
    </div>
</x-layouts.child>
