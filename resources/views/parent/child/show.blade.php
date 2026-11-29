<x-layouts.parent>
    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('parent.dashboard') }}" class="p-2 text-rosookh-textMuted hover:text-parent-purple transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </a>
                <div>
                    <h1 class="text-2xl font-heading text-rosookh-primary">{{ $child->childProfile->nickname ?? $child->name }}</h1>
                    <p class="text-rosookh-textMuted">{{ $child->childProfile->getAge() }} سنوات • {{ $levelName }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 bg-parent-purple/10 text-parent-purple rounded-full text-sm font-medium">{{ $child->childProfile->total_stars ?? 0 }} ⭐</span>
                <span class="px-3 py-1 bg-rosookh-leaf/15 text-rosookh-leaf rounded-full text-sm font-medium">{{ $child->childProfile->current_streak ?? 0 }} يوم</span>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="card p-4">
                <p class="text-rosookh-textMuted text-sm">جلسات هذا الأسبوع</p>
                <p class="text-2xl font-bold text-rosookh-text">{{ $weekSessionsCount }}</p>
            </div>
            <div class="card p-4">
                <p class="text-rosookh-textMuted text-sm">آيات هذا الأسبوع</p>
                <p class="text-2xl font-bold text-rosookh-text">{{ $weekAyahs }}</p>
            </div>
            <div class="card p-4">
                <p class="text-rosookh-textMuted text-sm">مراجعات مستحقة</p>
                <p class="text-2xl font-bold text-rosookh-primary">{{ $dueReviews }}</p>
            </div>
            <div class="card p-4">
                <p class="text-rosookh-textMuted text-sm">مراجعات متأخرة</p>
                <p class="text-2xl font-bold text-rosookh-primary">{{ $overdueReviews }}</p>
            </div>
        </div>

        @if (session('success'))
            <div class="p-3 rounded-xl border border-rosookh-leaf/30 bg-rosookh-leaf/10 text-sm text-rosookh-leaf" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3 rounded-xl border border-rosookh-blush/30 bg-rosookh-blush/10 text-sm text-rosookh-primary" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- New Plan -->
        <div class="card p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-heading text-lg text-rosookh-text">{{ $activePlan ? 'ابدأ خطة جديدة' : 'لم تبدأ رحلة الحفظ بعد' }}</h2>
                <span class="text-sm text-rosookh-textMuted">{{ $activePlan ? 'ستستبدل الخطة النشطة' : 'اختر سورة ليظهر لطفلك أول مهمة' }}</span>
            </div>

            <form method="POST" action="{{ route('parent.child.plan.store', $child) }}" class="grid sm:grid-cols-[2fr_1fr_auto] gap-3 items-end">
                @csrf
                <div class="input-group">
                    <label for="target_surah_id" class="label">السورة</label>
                    <select id="target_surah_id" name="target_surah_id" class="input" required>
                        @foreach ($surahs as $surah)
                            <option value="{{ $surah->id }}" {{ (int) old('target_surah_id') === $surah->id ? 'selected' : '' }}>
                                {{ $surah->number }}. {{ $surah->name_ar }} ({{ $surah->ayah_count }} آية)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="input-group">
                    <label for="daily_target_ayahs" class="label">آيات يومياً</label>
                    <input type="number" id="daily_target_ayahs" name="daily_target_ayahs" class="input" min="1" max="10" value="{{ old('daily_target_ayahs', 3) }}" required>
                </div>
                <button type="submit" class="btn btn-primary">أنشئ الخطة</button>
            </form>
        </div>

        <!-- Active Plan Progress -->
        @if ($activePlan)
            <div class="card p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-heading text-lg text-rosookh-text">{{ $activePlan->name }}</h2>
                    <span class="px-3 py-1 badge badge-success rounded-full text-sm font-medium">{{ $planProgress }}%</span>
                </div>
                <div class="w-full h-3 bg-rosookh-border rounded-full overflow-hidden mb-2">
                    <div class="h-full bg-parent-purple rounded-full transition-all duration-500" style="width: {{ $planProgress }}%"></div>
                </div>
                <div class="flex justify-between text-sm text-rosookh-textMuted">
                    <span>{{ $activePlan->getCompletedAyahsCount() }} من {{ $activePlan->getTotalAyahsCount() }} آية</span>
                    <span>{{ $activePlan->items()->where('status', 'pending')->count() }} مهام متبقية</span>
                </div>
            </div>
        @endif

        <!-- Child Login Credentials -->
        <div class="card p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-heading text-lg text-rosookh-text">بيانات دخول طفلك</h2>
                <span class="text-sm text-rosookh-textMuted">يستخدمها الطفل للدخول إلى لوحته</span>
            </div>
            <form method="POST" action="{{ route('parent.child.credentials', $child) }}" class="grid sm:grid-cols-3 gap-3 items-end">
                @csrf
                <div class="input-group">
                    <label for="child_email" class="label">بريد الدخول</label>
                    <input type="email" id="child_email" name="email" class="input" value="{{ old('email', $child->email) }}" required>
                </div>
                <div class="input-group">
                    <label for="child_password" class="label">كلمة مرور جديدة</label>
                    <input type="password" id="child_password" name="password" class="input" autocomplete="new-password" placeholder="اتركها فارغة لتبقى كما هي">
                </div>
                <div class="input-group">
                    <label for="child_password_confirmation" class="label">تأكيد كلمة المرور</label>
                    <input type="password" id="child_password_confirmation" name="password_confirmation" class="input" autocomplete="new-password">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="btn btn-primary">حفظ بيانات الدخول</button>
                </div>
            </form>
        </div>

        <!-- Tabs -->
        <div class="card overflow-hidden">
            <div class="border-b border-rosookh-border" role="tablist">
                <button class="tab-btn px-6 py-3 text-sm font-medium text-parent-purple border-b-2 border-parent-purple" data-tab="sessions" role="tab" aria-selected="true">الجلسات</button>
                <button class="tab-btn px-6 py-3 text-sm font-medium text-rosookh-textMuted border-b-2 border-transparent hover:text-rosookh-text" data-tab="progress" role="tab">التقدم</button>
                <button class="tab-btn px-6 py-3 text-sm font-medium text-rosookh-textMuted border-b-2 border-transparent hover:text-rosookh-text" data-tab="review" role="tab">المراجعة</button>
                <button class="tab-btn px-6 py-3 text-sm font-medium text-rosookh-textMuted border-b-2 border-transparent hover:text-rosookh-text" data-tab="achievements" role="tab">الإنجازات</button>
            </div>

            <!-- Sessions Tab -->
            <div class="p-6 tab-panel" id="tab-sessions" role="tabpanel">
                <div class="space-y-3">
                    @foreach ($recentSessions as $session)
                        <article class="flex items-center justify-between p-4 bg-rosookh-secondary/30 rounded-xl hover:bg-rosookh-secondary/50 transition-colors">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center
                                    @if($session->type === 'memorize') bg-rosookh-sage/12 text-rosookh-sage
                                    @elseif($session->type === 'recite') bg-rosookh-leaf/15 text-rosookh-leaf
                                    @elseif($session->type === 'review') bg-rosookh-primary/15 text-rosookh-primary
                                    @else bg-rosookh-blush/15 text-rosookh-primary @endif">
                                    @if($session->type === 'memorize')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"></path></svg>
                                    @elseif($session->type === 'recite')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                                    @elseif($session->type === 'review')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    @else
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5zm14 14H5V7h14v12z"></path></svg>
                                    @endif
                                </div>
                                <div>
                                    <p class="font-medium text-rosookh-text">{{ $session->plan ? $session->plan->name : 'جلسة حرة' }}</p>
                                    <p class="text-sm text-rosookh-textMuted">{{ $session->ayahs_count }} آية • {{ $session->getDurationFormatted() }} • {{ $session->getAccuracyPercent() }}% دقة</p>
                                </div>
                            </div>
                            <div class="text-left text-sm text-rosookh-textMuted">
                                <p>{{ $session->started_at->format('Y/m/d H:i') }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($recentSessions->isEmpty())
                    <div class="p-12 text-center text-rosookh-textMuted">
                        <svg class="w-12 h-12 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                        <p>لا توجد جلسات حديثة</p>
                    </div>
                @endif
            </div>

            <!-- Progress Tab -->
            <div class="p-6 tab-panel hidden" id="tab-progress" role="tabpanel">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Surah Progress -->
                    <div class="bg-rosookh-secondary/30 rounded-xl p-6">
                        <h3 class="font-heading text-lg text-rosookh-text mb-4">تقدم السور</h3>
                        <div class="space-y-3" id="parent-surah-progress">
                            @foreach ($surahProgress as $progress)
                                <div class="p-3 card">
                                    <div class="flex justify-between mb-1">
                                        <span class="font-medium text-rosookh-text">{{ $progress['surah_name'] }}</span>
                                        <span class="text-sm font-bold text-parent-purple">{{ $progress['percent'] }}%</span>
                                    </div>
                                    <div class="w-full h-2 bg-rosookh-border rounded-full overflow-hidden">
                                        <div class="h-full bg-parent-purple rounded-full" style="width: {{ $progress['percent'] }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Weekly Activity -->
                    <div class="bg-rosookh-secondary/30 rounded-xl p-6">
                        <h3 class="font-heading text-lg text-rosookh-text mb-4">نشاط هذا الأسبوع</h3>
                        <div class="flex justify-between items-end h-32" id="weekly-activity-chart">
                            @php
                                $days = ['أحد', 'اثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت'];
                                $startOfWeek = now()->startOfWeek();
                                $weeklyCounts = $child->sessions()
                                    ->whereBetween('started_at', [$startOfWeek, $startOfWeek->copy()->endOfWeek()])
                                    ->completed()
                                    ->get()
                                    ->groupBy(fn($s) => $s->started_at->format('Y-m-d'))
                                    ->map->count()
                                    ->toArray();
                                $max = empty($weeklyCounts) ? 0 : max($weeklyCounts);
                            @endphp
                            @foreach ($days as $i => $day)
                                @php
                                    $date = $startOfWeek->copy()->addDays($i);
                                    $count = $weeklyCounts[$date->format('Y-m-d')] ?? 0;
                                    $height = $max > 0 ? ($count / $max) * 100 : 0;
                                @endphp
                                <div class="flex flex-col items-center gap-2">
                                    <div class="w-10 bg-parent-purple rounded-t transition-all hover:opacity-80" style="height: {{ $height }}%; min-height: 4px;"></div>
                                    <span class="text-xs text-rosookh-textMuted">{{ $day }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Review Tab -->
            <div class="p-6 tab-panel hidden" id="tab-review" role="tabpanel">
                @if ($dueReviews > 0 || $overdueReviews > 0)
                    <div class="space-y-3">
                        @php
                            $reviews = \App\Models\ReviewQueue::where('user_id', $child->id)
                                ->where('status', 'due')
                                ->where('due_date', '<=', now()->toDateString())
                                ->with('ayah.surah')
                                ->orderBy('due_date')
                                ->limit(10)
                                ->get();
                        @endphp
                        @foreach ($reviews as $review)
                            <div class="p-4 bg-{{ $review->isOverdue() ? 'red' : 'amber' }}-50 border border-{{ $review->isOverdue() ? 'red' : 'amber' }}-200 rounded-xl">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <span class="px-2 py-1 text-xs font-bold rounded-full
                                            @if($review->isOverdue()) bg-rosookh-blush/15 text-rosookh-primary
                                            @else bg-rosookh-primary/15 text-rosookh-primary @endif">
                                            {{ $review->isOverdue() ? 'متأخرة' : 'مستحقة' }}
                                        </span>
                                        <div>
                                            <p class="font-medium text-rosookh-text">{{ $review->ayah->surah->name_ar }}:{{ $review->ayah->number_in_surah }}</p>
                                            <p class="text-xs text-rosookh-textMuted">تكرار {{ $review->repetitions }} • فاصل {{ $review->interval_days }} يوم</p>
                                        </div>
                                    </div>
                                    <a href="{{ route('adult.recite.show', ['session' => 'review', 'ayah' => $review->ayah_id]) }}" class="btn-sm btn-primary" target="_blank">مراجعة</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-12 text-center text-rosookh-textMuted">
                        <svg class="w-12 h-12 mx-auto mb-3 text-rosookh-leaf" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <p>لا توجد مراجعات مستحقة أو متأخرة</p>
                        <p class="text-sm mt-1">ممتاز! طفلك مُحدّث في مراجعاته</p>
                    </div>
                @endif
            </div>

            <!-- Achievements Tab -->
            <div class="p-6 tab-panel hidden" id="tab-achievements" role="tabpanel">
                @if ($childAchievements->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($childAchievements as $achievement)
                            <div class="p-4 bg-gradient-to-r from-rosookh-secondary to-rosookh-bgDeep rounded-xl border border-rosookh-primary/20">
                                <div class="flex items-center gap-3">
                                    <span class="text-3xl">{{ $achievement->icon }}</span>
                                    <div>
                                        <p class="font-medium text-rosookh-primary">{{ $achievement->title }}</p>
                                        <p class="text-xs text-child-sky">{{ $achievement->description }}</p>
                                    </div>
                                </div>
                                <div class="mt-2 text-right">
                                    <span class="px-2 py-1 bg-rosookh-primary text-white text-xs rounded-full">+{{ $achievement->points_awarded }} نقطة</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-12 text-center text-child-sky">
                        <span class="text-4xl block mb-2">🌟</span>
                        <p>لا إنجازات بعد، ستبدأ بالظهور مع تقدم طفلك</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Encourage Button -->
        <div class="text-center pt-4">
            <button id="encourage-btn" class="btn-primary px-8 py-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                أرسل تشجيعاً لطفلك
            </button>
        </div>
    </div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Tab switching
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabPanels = document.querySelectorAll('.tab-panel');

    tabButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.tab;

            tabButtons.forEach(b => {
                b.classList.remove('text-parent-purple', 'border-parent-purple');
                b.classList.add('text-rosookh-textMuted', 'border-transparent');
            });
            btn.classList.remove('text-rosookh-textMuted', 'border-transparent');
            btn.classList.add('text-parent-purple', 'border-parent-purple');

            tabPanels.forEach(p => p.classList.add('hidden'));
            document.getElementById(`tab-${tab}`)?.classList.remove('hidden');
        });
    });

    // Encourage button
    document.getElementById('encourage-btn')?.addEventListener('click', async () => {
        const btn = document.getElementById('encourage-btn');
        const original = btn.innerHTML;
        btn.innerHTML = '<svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg> جاري الإرسال...';
        btn.disabled = true;

        try {
            const response = await fetch('{{ route('parent.child.encourage', $child) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({})
            });

            if (!response.ok) {
                throw new Error('send failed');
            }
            btn.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg> تم الإرسال!';
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-success');
            setTimeout(() => {
                btn.innerHTML = original;
                btn.classList.remove('btn-success');
                btn.classList.add('btn-primary');
                btn.disabled = false;
            }, 2000);
        } catch (err) {
            btn.innerHTML = original;
            btn.disabled = false;
        }
    });
});
</script>
@endpush

</x-layouts.parent>
