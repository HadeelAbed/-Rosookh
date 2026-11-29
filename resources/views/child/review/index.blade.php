<x-layouts.child>
    <div class="max-w-2xl mx-auto space-y-5">
        <div class="card p-6 text-center">
            <span class="text-5xl block mb-2">🔁</span>
            <h1 class="text-2xl font-heading text-rosookh-primary">راجع آياتك</h1>
            <p class="text-rosookh-textMuted mt-1">اقرأ الآية من حفظك، ثم قل لنا كيف كانت.</p>
            <div class="flex flex-wrap justify-center gap-2 mt-3 text-xs">
                <span class="chip" id="remaining-chip">{{ $reviews->count() }} آية مستحقة</span>
                @if ($overdueCount > 0)
                    <span class="chip text-rosookh-primary">{{ $overdueCount }} متأخرة</span>
                @endif
                <span class="chip">⭐ {{ $totalStars }} نجمة</span>
            </div>
            <p id="review-notice" class="hidden mt-3 rounded-xl border border-rosookh-leaf/40 bg-rosookh-leaf/10 px-3 py-2 text-sm text-rosookh-leaf"></p>
        </div>

        <div id="review-empty" class="{{ $reviews->isEmpty() ? '' : 'hidden' }} card p-8 text-center">
            <span class="text-5xl block mb-2">🌿</span>
            <p class="font-heading text-rosookh-primary">ما شاء الله، ما عندك مراجعات اليوم</p>
            <p class="text-sm text-rosookh-textMuted mt-1">
                @if ($nextDueDate)
                    أقرب مراجعة قادمة: {{ \Illuminate\Support\Carbon::parse($nextDueDate)->translatedFormat('j F') }}
                @else
                    سمّع آيات جديدة، وأول ما تحتاج مراجعة بنذكّرك فيها.
                @endif
            </p>
            <a href="{{ route('child.dashboard') }}" class="btn-kid-primary mt-4 inline-flex">العودة للرئيسية</a>
        </div>

        <div id="review-list" class="space-y-3">
            @foreach ($reviews as $review)
                @php($ayah = $review->ayah)
                <div class="review-item card p-4" data-review-id="{{ $review->id }}">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-medium text-child-sky">
                            {{ $ayah->surah?->name_ar }} · آية {{ $ayah->number_in_surah }}
                        </span>
                        @if ($review->isOverdue())
                            <span class="text-xs text-rosookh-primary">مستحقة من {{ $review->due_date->translatedFormat('j F') }}</span>
                        @endif
                    </div>

                    <div class="review-text quran-text-large text-rosookh-text text-center p-4 bg-rosookh-secondary rounded-xl cursor-pointer select-none" data-revealed="false">
                        <span class="review-body blur-sm">{{ $ayah->text_uthmani }}</span>
                        <span class="review-reveal-note block text-xs text-rosookh-textMuted mt-2">اقرأها من حفظك ثم اضغط لكشفها</span>
                    </div>

                    <div class="flex flex-wrap justify-center gap-2 mt-3 review-rate-group">
                        <button type="button" class="review-play p-2 rounded-xl bg-child-sky text-white" data-ayah-id="{{ $ayah->id }}" aria-label="استمع للآية">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        </button>
                        <button type="button" class="review-rate btn-kid-secondary" data-rating="2">أعيدها</button>
                        <button type="button" class="review-rate btn-kid-secondary" data-rating="3">صعبة</button>
                        <button type="button" class="review-rate btn-kid-primary" data-rating="4">جيدة</button>
                        <button type="button" class="review-rate btn-kid-primary" data-rating="5">سهلة</button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const list = document.getElementById('review-list');
        const empty = document.getElementById('review-empty');
        const remainingChip = document.getElementById('remaining-chip');
        const notice = document.getElementById('review-notice');
        let remaining = list.querySelectorAll('.review-item').length;

        const playIcon = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>';
        const stopIcon = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12"/></svg>';
        const audio = new Audio();
        let playingBtn = null;

        function resetPlay() {
            if (!playingBtn) return;
            playingBtn.innerHTML = playIcon;
            playingBtn.classList.remove('ring-2', 'ring-offset-2', 'ring-rosookh-primary');
            playingBtn = null;
        }

        audio.addEventListener('ended', resetPlay);
        audio.addEventListener('pause', resetPlay);

        function showNotice(text) {
            notice.textContent = text;
            notice.classList.remove('hidden');
        }

        function updateRemaining() {
            remainingChip.textContent = `${remaining} آية مستحقة`;
            if (remaining === 0) empty.classList.remove('hidden');
        }

        document.querySelectorAll('.review-text').forEach(el => {
            el.addEventListener('click', () => {
                if (el.dataset.revealed === 'true') return;
                el.dataset.revealed = 'true';
                el.querySelector('.review-body').classList.remove('blur-sm');
                el.querySelector('.review-reveal-note').textContent = el.querySelector('.review-reveal-note').textContent.replace('اقرأها من حفظك ثم اضغط لكشفها', 'الآن قيّم نفسك بالأزرار تحت');
            });
        });

        document.querySelectorAll('.review-play').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (playingBtn === btn && !audio.paused) {
                    audio.pause();
                    audio.currentTime = 0;
                    resetPlay();
                    return;
                }

                try {
                    const response = await fetch(`/api/quran/audio/${btn.dataset.ayahId}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!response.ok) throw new Error(`audio ${response.status}`);
                    const data = await response.json();
                    const url = data?.file_path || data?.url;
                    if (!url) throw new Error('audio url missing');

                    resetPlay();
                    audio.src = url;
                    await audio.play();
                    btn.innerHTML = stopIcon;
                    btn.classList.add('ring-2', 'ring-offset-2', 'ring-rosookh-primary');
                    playingBtn = btn;
                } catch (err) {
                    console.error('audio', err);
                    showNotice('تعذّر تشغيل التلاوة، جرّب مرة أخرى.');
                }
            });
        });

        document.querySelectorAll('.review-rate').forEach(btn => {
            btn.addEventListener('click', async () => {
                const item = btn.closest('.review-item');
                const group = item.querySelector('.review-rate-group');
                const rating = Number(btn.dataset.rating);

                group.querySelectorAll('.review-rate').forEach(b => { b.disabled = true; });

                try {
                    const response = await fetch('/api/review/complete', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({
                            review_id: Number(item.dataset.reviewId),
                            rating,
                        }),
                    });

                    if (!response.ok) throw new Error('review failed');

                    const updated = await response.json();

                    if (rating === 2) {
                        // «أعيدها»: تبقى مستحقة اليوم، نرجّعها آخر القائمة
                        group.querySelectorAll('.review-rate').forEach(b => { b.disabled = false; });
                        list.appendChild(item);
                        item.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        showNotice('تمام، بنرجع نعيدها بعد شوي 💪');
                        return;
                    }

                    item.remove();
                    remaining = Math.max(0, remaining - 1);
                    updateRemaining();
                    showNotice(`أحسنت! المراجعة القادمة بعد ${updated.interval_days} ${updated.interval_days === 1 ? 'يوم' : 'أيام'} 🌟`);
                } catch (err) {
                    console.error('review', err);
                    group.querySelectorAll('.review-rate').forEach(b => { b.disabled = false; });
                    showNotice('صار خطأ بالحفظ، جرّب مرة أخرى.');
                }
            });
        });
    });
    </script>
    @endpush
</x-layouts.child>
