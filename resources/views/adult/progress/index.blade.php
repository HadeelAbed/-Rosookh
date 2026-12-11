<x-layouts.adult>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-primary">تقدمي وإحصائياتي</h1>
                <p class="text-rosookh-textMuted">متابعة رحلتك في حفظ القرآن الكريم</p>
            </div>
            <div class="flex items-center gap-3">
                <select id="period-select" class="input w-auto">
                    <option value="week">هذا الأسبوع</option>
                    <option value="month" selected>هذا الشهر</option>
                    <option value="quarter">آخر 3 أشهر</option>
                    <option value="year">هذا العام</option>
                    <option value="all">كل الوقت</option>
                </select>
            </div>
        </div>

        <!-- Key Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="card p-5">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-rosookh-primary/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-rosookh-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted text-sm">إجمالي الآيات المحفوظة</p>
                        <p class="text-2xl font-bold text-rosookh-text" id="total-memorized">{{ $totalMemorized }}</p>
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-rosookh-sage/12 flex items-center justify-center">
                        <svg class="w-6 h-6 text-rosookh-sage" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted text-sm">إجمالي وقت الحفظ</p>
                        <p class="text-2xl font-bold text-rosookh-text" id="total-time">{{ $totalTime }}</p>
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-rosookh-primary/15 flex items-center justify-center">
                        <svg class="w-6 h-6 text-rosookh-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted text-sm">السلسلة الحالية</p>
                        <p class="text-2xl font-bold text-rosookh-text" id="current-streak">{{ $currentStreak }} يوم</p>
                        <p class="text-xs text-rosookh-textMuted mt-1" id="last-session">
                            @if ($lastSessionAt?->isToday())
                                آخر تسميع: اليوم
                            @elseif ($lastSessionAt?->isYesterday())
                                آخر تسميع: أمس
                            @elseif ($lastSessionAt)
                                آخر تسميع: {{ $lastSessionAt->format('Y/m/d') }}
                            @else
                                لا تسميع مسجّل بعد
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-rosookh-blush/15 flex items-center justify-center">
                        <svg class="w-6 h-6 text-rosookh-blush" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted text-sm">عدد السور المكتملة</p>
                        <p class="text-2xl font-bold text-rosookh-text" id="completed-surahs">{{ $completedSurahs }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Weekly Activity Heatmap -->
            <div class="card p-6">
                <h2 class="font-heading text-lg text-rosookh-text mb-4">نشاط الأسبوع الماضي</h2>
                <div class="flex flex-wrap gap-1 justify-center" id="activity-heatmap">
                    @foreach ($activity as $day)
                        @php
                            $level = match (true) {
                                $day['count'] === 0 => 0,
                                $day['count'] === 1 => 1,
                                $day['count'] === 2 => 2,
                                $day['count'] <= 4 => 3,
                                default => 4,
                            };
                            $levels = ['bg-rosookh-border', 'bg-rosookh-primary/20', 'bg-rosookh-primary/50', 'bg-rosookh-primary', 'bg-rosookh-primaryDeep'];
                        @endphp
                        <div class="w-10 h-10 rounded {{ $levels[$level] }} flex items-center justify-center text-xs font-medium {{ $level > 0 ? 'text-rosookh-ink' : 'text-rosookh-textMuted' }}"
                             title="{{ $day['date']->format('Y-m-d') }} · {{ $day['count'] }} جلسة">
                            {{ $level > 0 ? '✓' : '' }}
                        </div>
                    @endforeach
                </div>
                <div class="flex justify-center gap-4 mt-4 text-xs text-rosookh-textMuted">
                    <div class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-rosookh-border"></span> لا نشاط</div>
                    <div class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-rosookh-primary/20"></span> خفيف</div>
                    <div class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-rosookh-primary/50"></span> متوسط</div>
                    <div class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-rosookh-primary"></span> نشط</div>
                    <div class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-rosookh-primaryDeep"></span> مكثف</div>
                </div>
            </div>

            <!-- Progress by Surah -->
            <div class="card p-6">
                <h2 class="font-heading text-lg text-rosookh-text mb-4">تقدم السور</h2>
                <div class="space-y-4" id="surah-progress-list">
                    @foreach ($planProgress as $progress)
                        <div class="p-3 bg-rosookh-secondary/30 rounded-xl">
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-medium text-rosookh-text">{{ $progress['surah_name'] }}</span>
                                <span class="text-sm font-bold text-rosookh-primary">{{ $progress['percent'] }}%</span>
                            </div>
                            <div class="w-full h-2 bg-rosookh-border rounded-full overflow-hidden">
                                <div class="h-full bg-rosookh-primary rounded-full" style="width: {{ $progress['percent'] }}%"></div>
                            </div>
                            <p class="text-xs text-rosookh-textMuted mt-1">{{ $progress['memorized'] }} من {{ $progress['total'] }} آية</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Sessions Timeline -->
        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">سجل الجلسات</h2>
            <div class="space-y-3" id="sessions-timeline">
                @foreach ($recentSessions as $session)
                    <article class="flex items-center justify-between p-4 bg-rosookh-secondary/30 rounded-xl hover:bg-rosookh-secondary/50 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center
                                @if($session->type === 'memorize') bg-rosookh-sage/12 text-rosookh-sage
                                @elseif($session->type === 'recite') bg-rosookh-leaf/15 text-rosookh-leaf
                                @elseif($session->type === 'review') bg-rosookh-primary/15 text-rosookh-primary
                                @else bg-rosookh-blush/15 text-rosookh-blush @endif">
                                @if($session->type === 'memorize')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"></path></svg>
                                @elseif($session->type === 'recite')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                                @elseif($session->type === 'review')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                @else
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5zm14 14H5V7h14v12z"></path></svg>
                                @endif
                            </div>
                            <div>
                                <p class="font-medium text-rosookh-text">{{ $session->plan ? $session->plan->name : 'جلسة حرة' }}</p>
                                <p class="text-sm text-rosookh-textMuted">{{ $session->ayahs_count }} آية • {{ $session->getDurationFormatted() }}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-medium text-rosookh-text">{{ $session->started_at->format('Y/m/d') }}</p>
                            <p class="text-xs text-rosookh-textMuted">{{ $session->started_at->format('H:i') }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <!-- Weak Areas -->
        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">مواضع تحتاج مراجعة</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="weak-areas">
                @foreach ($weakAreas as $area)
                    <div class="p-4 bg-rosookh-blush/10 border border-rosookh-blush/25 rounded-xl">
                        <div class="flex items-start justify-between mb-2">
                            <h3 class="font-medium text-rosookh-blush">{{ $area['surah_name'] }}</h3>
                            <span class="px-2 py-0.5 text-xs bg-rosookh-blush/15 text-rosookh-blush rounded">{{ $area['count'] }} مرة</span>
                        </div>
                        <p class="text-sm text-rosookh-blush">آيات: {{ $area['ayahs'] }}</p>
                        <a href="{{ route('adult.recite.show', ['session' => 'review', 'surah' => $area['surah_id']]) }}" class="text-sm text-rosookh-blush hover:underline mt-2 inline-block">مراجعة الآن</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

</x-layouts.adult>
