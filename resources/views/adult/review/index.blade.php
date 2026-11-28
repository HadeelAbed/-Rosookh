<x-layouts.adult>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-primary">المراجعة</h1>
                <p class="text-rosookh-textMuted">راجع ما حفظته لتثبيته في الذاكرة</p>
            </div>
            <div class="flex items-center gap-3">
                <select id="filter-select" class="input w-auto">
                    <option value="due">مستحقة اليوم</option>
                    <option value="upcoming">قادمة</option>
                    <option value="overdue">متأخرة</option>
                    <option value="all">الكل</option>
                </select>
                <button id="start-review-btn" class="btn-primary">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    بدء المراجعة
                </button>
            </div>
        </div>

        <!-- Result notice -->
        <div id="review-notice" class="hidden p-4 rounded-xl border border-rosookh-leaf/30 bg-rosookh-leaf/10 text-rosookh-leaf" role="status"></div>

        <!-- Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="card p-5">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-rosookh-blush/15 flex items-center justify-center">
                        <svg class="w-6 h-6 text-rosookh-blush" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted text-sm">متأخرة</p>
                        <p class="text-2xl font-bold text-rosookh-blush" id="overdue-count">{{ $overdueCount }}</p>
                    </div>
                </div>
            </div>
            <div class="card p-5">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-rosookh-primary/15 flex items-center justify-center">
                        <svg class="w-6 h-6 text-rosookh-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted text-sm">مستحقة اليوم</p>
                        <p class="text-2xl font-bold text-rosookh-primary" id="due-count">{{ $dueReviews->count() }}</p>
                    </div>
                </div>
            </div>
            <div class="card p-5">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-rosookh-leaf/15 flex items-center justify-center">
                        <svg class="w-6 h-6 text-rosookh-leaf" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted text-sm">مكتملة هذا الأسبوع</p>
                        <p class="text-2xl font-bold text-rosookh-leaf" id="completed-week">{{ $completedThisWeek }}</p>
                    </div>
                </div>
            </div>
            <div class="card p-5">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-rosookh-sage/12 flex items-center justify-center">
                        <svg class="w-6 h-6 text-rosookh-sage" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted text-sm">معدل السهولة</p>
                        <p class="text-2xl font-bold text-rosookh-sage" id="avg-ease">{{ number_format($avgEase, 1) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Review Queue -->
        <div class="card overflow-hidden">
            <div class="p-4 border-b border-rosookh-border bg-rosookh-secondary/30 flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-heading text-lg text-rosookh-text">قائمة المراجعة</h2>
                @if ($upcomingReviews->isNotEmpty())
                    <p class="text-xs text-rosookh-textMuted">
                        عندك <span id="upcoming-count" class="font-bold text-rosookh-primary">{{ $upcomingReviews->count() }}</span>
                        آية قادمة — تقدر تراجعها الآن بدل ما تنتظر موعدها
                    </p>
                @endif
            </div>

            <div class="divide-y divide-rosookh-border/50" id="review-list">
                @foreach ($reviews as $review)
                    @php $isUpcoming = $review->due_date->gt(today()); @endphp
                    <article class="review-item p-4 hover:bg-rosookh-secondary/30 transition-colors {{ $review->isOverdue() ? 'bg-rosookh-blush/10' : '' }}"
                             data-review-id="{{ $review->id }}"
                             data-ayah-id="{{ $review->ayah_id }}"
                             data-upcoming="{{ $isUpcoming ? 1 : 0 }}">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <!-- Interval Badge -->
                                <div class="flex-shrink-0 w-16 h-16 rounded-xl flex items-center justify-center
                                    @if($review->isOverdue()) bg-rosookh-blush/15 text-rosookh-blush
                                    @elseif($review->interval_days <= 3) bg-rosookh-primary/15 text-rosookh-primary
                                    @else bg-rosookh-leaf/15 text-rosookh-leaf @endif">
                                    <div class="text-center">
                                        <p class="text-2xl font-bold">{{ $review->interval_days }}</p>
                                        <p class="text-xs">يوم</p>
                                    </div>
                                </div>

                                <!-- Ayah Info -->
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <h3 class="font-heading text-lg text-rosookh-text">{{ $review->ayah->surah->name_ar }}</h3>
                                        <span class="px-2 py-0.5 text-xs font-medium bg-rosookh-primary/10 text-rosookh-primary rounded">
                                            آية {{ $review->ayah->number_in_surah }}
                                        </span>
                                        @if ($isUpcoming)
                                            <span data-upcoming-badge class="px-2 py-0.5 text-xs font-medium bg-rosookh-sage/15 text-rosookh-sage rounded">
                                                قادمة {{ $review->due_date->translatedFormat('j F') }}
                                            </span>
                                        @endif
                                        @if ($review->ayah->sajdah)
                                            <span class="px-2 py-0.5 text-xs font-medium bg-rosookh-leaf/15 text-rosookh-leaf rounded">سجدة</span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-rosookh-textMuted">
                                        صفحة {{ $review->ayah->page_number }} • جزء {{ $review->ayah->juz_number }} • تكرار {{ $review->repetitions }}
                                    </p>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex flex-col items-end gap-3">
                            <div class="flex items-center gap-2">
                                <button class="review-play-btn p-2 rounded-lg bg-rosookh-secondary/50 hover:bg-rosookh-primary hover:text-rosookh-ink transition-colors text-rosookh-text"
                                        data-ayah-id="{{ $review->ayah_id }}"
                                        aria-label="استمع للآية">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5zm14 14H5V7h14v12z"></path></svg>
                                </button>
                                <a href="{{ route('adult.recite.show', ['session' => 'review', 'ayah' => $review->ayah_id]) }}" class="btn-sm btn-primary">
                                    تسميع الآية
                                </a>
                            </div>

                            <!-- تقييم المراجعة: يحدّث موعد الآية التالي -->
                            <div class="flex flex-wrap items-center gap-2 review-rate-group">
                                <span class="text-xs text-rosookh-textMuted">قيّم مراجعتك:</span>
                                <button type="button" class="review-rate-btn px-3 py-1.5 rounded-lg border border-rosookh-blush/40 text-rosookh-blush hover:bg-rosookh-blush/10 text-xs font-medium transition-colors disabled:opacity-50" data-rating="2">أعدها</button>
                                <button type="button" class="review-rate-btn px-3 py-1.5 rounded-lg border border-rosookh-primary/35 text-rosookh-primary hover:bg-rosookh-primary/10 text-xs font-medium transition-colors disabled:opacity-50" data-rating="3">صعبة</button>
                                <button type="button" class="review-rate-btn px-3 py-1.5 rounded-lg border border-rosookh-leaf/40 text-rosookh-leaf hover:bg-rosookh-leaf/10 text-xs font-medium transition-colors disabled:opacity-50" data-rating="4">جيدة</button>
                                <button type="button" class="review-rate-btn px-3 py-1.5 rounded-lg border border-rosookh-sage/40 text-rosookh-sage hover:bg-rosookh-sage/10 text-xs font-medium transition-colors disabled:opacity-50" data-rating="5">سهلة</button>
                            </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div id="review-empty" class="p-12 text-center {{ $reviews->isEmpty() ? '' : 'hidden' }}">
                <svg class="w-16 h-16 mx-auto text-rosookh-textMuted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <h3 class="mt-4 text-lg font-medium text-rosookh-text">لا توجد مراجعات مستحقة اليوم</h3>
                <p class="text-rosookh-textMuted mt-1">أحسنت! أنت مُحدّث في مراجعاتك</p>
                @if ($upcomingReviews->isNotEmpty())
                    <p class="text-rosookh-textMuted mt-2 text-sm">
                        عندك {{ $upcomingReviews->count() }} آية قادمة — بدّل الفلتر إلى «قادمة» لعرضها ومراجعتها الآن.
                    </p>
                @endif
            </div>
        </div>

        <!-- Upcoming Schedule -->
        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">المراجعات القادمة (٧ أيام)</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-right text-rosookh-textMuted border-b border-rosookh-border">
                            <th class="pb-2">التاريخ</th>
                            <th class="pb-2">عدد المراجعات</th>
                            <th class="pb-2">التفاصيل</th>
                        </tr>
                    </thead>
                    <tbody id="upcoming-schedule">
                        @foreach ($forecast as $day)
                            <tr class="border-b border-rosookh-border/50">
                                <td class="py-3 text-rosookh-text">{{ $day['date']->translatedFormat('l j F') }}</td>
                                <td class="py-3 text-center font-medium {{ $day['count'] > 0 ? 'text-rosookh-primary' : 'text-rosookh-textMuted' }}">{{ $day['count'] }}</td>
                                <td class="py-3 text-rosookh-textMuted">{{ $day['count'] > 0 ? 'آيات مستحقة للمراجعة' : 'لا مراجعات' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const audio = new Audio();

    // تحميل صوت أول آية مسبقاً حتى يكون أول ضغط فورياً
    (() => {
        const first = document.querySelector('[data-ayah-id]');
        if (!first) return;
        fetch(`/api/quran/audio/${first.dataset.ayahId}`)
            .then(res => (res.ok ? res.json() : null))
            .then(data => {
                const url = data?.file_path || data?.url;
                if (!url) return;
                const pre = new Audio();
                pre.preload = 'auto';
                pre.src = url;
                pre.load();
            })
            .catch(() => {});
    })();

    const filterSelect = document.getElementById('filter-select');
    const reviewItems = document.querySelectorAll('.review-item');
    const startReviewBtn = document.getElementById('start-review-btn');

    // Filter — المستحقة اليوم فقط هي الافتراضية، فما تظهر القادمة كأنها مستحقة
    const emptyState = document.getElementById('review-empty');

    function syncEmptyState() {
        if (!emptyState) return;
        const anyVisible = Array.from(reviewItems)
            .some(item => item.isConnected && !item.classList.contains('hidden'));
        emptyState.classList.toggle('hidden', anyVisible);
    }

    function applyFilter() {
        const filter = filterSelect.value;
        reviewItems.forEach(item => {
            const isOverdue = item.classList.contains('bg-rosookh-blush/10');
            const isUpcoming = item.dataset.upcoming === '1';
            if (filter === 'all') {
                item.classList.remove('hidden');
            } else if (filter === 'upcoming') {
                item.classList.toggle('hidden', !isUpcoming);
            } else if (filter === 'overdue') {
                item.classList.toggle('hidden', !isOverdue || isUpcoming);
            } else if (filter === 'due') {
                item.classList.toggle('hidden', isOverdue || isUpcoming);
            }
        });
        syncEmptyState();
    }

    filterSelect.addEventListener('change', applyFilter);
    applyFilter();

    // Play audio — زر واحد للتشغيل والإيقاف
    const STOP_ICON = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12"/></svg>';
    let playingBtn = null;

    function resetPlayingBtn() {
        if (!playingBtn) return;

        playingBtn.innerHTML = playingBtn.dataset.playIcon;
        playingBtn.setAttribute('aria-label', 'استمع للآية');
        playingBtn.classList.remove('ring-2', 'ring-offset-2', 'ring-rosookh-primary', 'bg-rosookh-primary', 'text-rosookh-ink');
        playingBtn = null;
    }

    audio.addEventListener('ended', resetPlayingBtn);
    audio.addEventListener('pause', () => {
        if (audio.paused) resetPlayingBtn();
    });

    document.querySelectorAll('.review-play-btn').forEach(btn => {
        btn.dataset.playIcon = btn.innerHTML;

        btn.addEventListener('click', async () => {
            // الضغط على نفس الآية أثناء تشغيلها يوقفها
            if (playingBtn === btn && !audio.paused) {
                audio.pause();
                audio.currentTime = 0;
                resetPlayingBtn();
                return;
            }

            const ayahId = btn.dataset.ayahId;

            try {
                // بلا تحديد قارئ: الخادم يعيد التلاوة الافتراضية المتاحة
                const response = await fetch(`/api/quran/audio/${ayahId}`, {
                    headers: { 'Accept': 'application/json' },
                });

                if (!response.ok) throw new Error(`audio ${response.status}`);

                const data = await response.json();
                const url = data?.file_path || data?.url;

                if (!url) throw new Error('audio url missing');

                resetPlayingBtn();
                audio.src = url;
                await audio.play();

                btn.innerHTML = STOP_ICON;
                btn.setAttribute('aria-label', 'إيقاف الآية');
                btn.classList.add('ring-2', 'ring-offset-2', 'ring-rosookh-primary');
                playingBtn = btn;
            } catch (err) {
                console.error('Audio error:', err);
                showNotice('تعذر تشغيل التلاوة، تحقق من الاتصال وحاول مرة أخرى.');
            }
        });
    });

    // Start review session - go to first due
    startReviewBtn.addEventListener('click', () => {
        // أول آية ظاهرة حسب الفلتر، وإن ما في مستحقة اليوم نبدأ بالقادمة
        const firstItem = document.querySelector('.review-item:not(.hidden) a[href*="recite"]')
            || document.querySelector('.review-item a[href*="recite"]');

        if (firstItem) {
            firstItem.click();
        } else {
            alert('لا توجد آيات في قائمة المراجعة بعد — سمّع آيات جديدة أولاً.');
        }
    });

    // تقييم المراجعة: يرسل التقييم للخادم ويحدّث موعد الآية القادم
    const notice = document.getElementById('review-notice');
    const dueCountEl = document.getElementById('due-count');
    const overdueCountEl = document.getElementById('overdue-count');

    function showNotice(text) {
        notice.textContent = text;
        notice.classList.remove('hidden');
    }

    document.querySelectorAll('.review-rate-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const item = btn.closest('.review-item');
            const group = item.querySelector('.review-rate-group');
            const wasOverdue = item.classList.contains('bg-rosookh-blush/10');
            const wasUpcoming = item.dataset.upcoming === '1';
            const upcomingCountEl = document.getElementById('upcoming-count');

            group.querySelectorAll('.review-rate-btn').forEach(b => { b.disabled = true; });

            try {
                const response = await fetch('/api/review/complete', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        review_id: parseInt(item.dataset.reviewId),
                        rating: parseInt(btn.dataset.rating),
                    }),
                });

                if (!response.ok) throw new Error('review failed');

                const updated = await response.json();
                const days = updated.interval_days;
                const again = btn.dataset.rating === '2';

                if (again) {
                    // "أعدها": الآية تبقى مستحقة اليوم، فنرجّعها آخر القائمة بدل ما تختفي
                    group.querySelectorAll('.review-rate-btn').forEach(b => { b.disabled = false; });

                    if (wasUpcoming) {
                        if (upcomingCountEl) {
                            upcomingCountEl.textContent = Math.max(0, parseInt(upcomingCountEl.textContent) - 1);
                        }
                        dueCountEl.textContent = parseInt(dueCountEl.textContent) + 1;
                        item.dataset.upcoming = '0';
                        const badge = item.querySelector('[data-upcoming-badge]');
                        if (badge) badge.remove();
                    }

                    const list = document.getElementById('review-list');
                    if (list && list.contains(item)) {
                        list.appendChild(item);
                    }

                    applyFilter();
                    showNotice('أعدتها — الآية باقية في قائمة اليوم، راجعها تاني لحد ما تثبت.');
                    return;
                }

                item.remove();
                syncEmptyState();

                if (wasUpcoming) {
                    if (upcomingCountEl) {
                        upcomingCountEl.textContent = Math.max(0, parseInt(upcomingCountEl.textContent) - 1);
                    }
                } else {
                    dueCountEl.textContent = Math.max(0, parseInt(dueCountEl.textContent) - 1);
                    if (wasOverdue) {
                        overdueCountEl.textContent = Math.max(0, parseInt(overdueCountEl.textContent) - 1);
                    }
                }

                if (document.querySelector('.review-item')) {
                    showNotice(`تم تسجيل المراجعة — ستعود هذه الآية بعد ${days} ${days === 1 ? 'يوم' : 'أيام'}.`);
                } else {
                    showNotice('أحسنت! أتممت كل المراجعات المستحقة اليوم.');
                }
            } catch (err) {
                group.querySelectorAll('.review-rate-btn').forEach(b => { b.disabled = false; });
                console.error('Review error:', err);
                showNotice('تعذر حفظ المراجعة، حاول مرة أخرى.');
            }
        });
    });
});
</script>
@endpush

</x-layouts.adult>
