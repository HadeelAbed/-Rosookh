<x-layouts.adult>
    <div class="space-y-6">
        <!-- Header with Progress -->
        <div class="card p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
                <div>
                    <a href="{{ route('adult.plan.show', $planItem->plan) }}" class="text-rosookh-textMuted hover:text-rosookh-primary text-sm mb-1 flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        العودة للخطة
                    </a>
                    <h1 class="font-heading text-2xl text-rosookh-text">{{ $planItem->surah->name_ar }}</h1>
                    <p class="text-rosookh-textMuted">آيات {{ $planItem->ayah_start }} – {{ $planItem->ayah_end }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-3 py-1 bg-rosookh-secondary/50 text-rosookh-text rounded-full text-sm font-medium">
                        {{ $planItem->ayahs_count }} آية
                    </span>
                    <span class="px-3 py-1 bg-rosookh-sage/10 text-rosookh-sage rounded-full text-sm font-medium">
                        صفحة {{ $ayahs->first()->page_number }}
                    </span>
                </div>
            </div>

            <!-- Progress Bar -->
            <div class="mb-4">
                <div class="flex justify-between text-sm text-rosookh-textMuted mb-1">
                    <span>تقدم الجلسة</span>
                    <span id="progress-text">0%</span>
                </div>
                <div class="w-full h-3 bg-rosookh-border rounded-full overflow-hidden">
                    <div id="progress-bar" class="h-full bg-rosookh-primary rounded-full transition-all duration-300" style="width: 0%"></div>
                </div>
            </div>

            <!-- Controls -->
            <div class="flex flex-wrap items-center gap-3">
                <select id="reciter-select" class="input w-auto">
                    @foreach ($recitations as $recitation)
                        <option value="{{ $recitation->slug }}" {{ $recitation->is_default ? 'selected' : '' }}>
                            {{ $recitation->name_ar }}
                        </option>
                    @endforeach
                </select>
                <select id="script-select" class="input w-auto">
                    <option value="uthmani" selected>رسم عثماني</option>
                    <option value="simple">نص مبسط</option>
                </select>
                <label class="flex items-center gap-2 text-sm text-rosookh-textMuted cursor-pointer">
                    <input type="checkbox" id="auto-play" class="w-4 h-4 text-rosookh-primary border-rosookh-border rounded focus:ring-rosookh-primary">
                    تشغيل تلقائي للآية التالية
                </label>
                <label class="flex items-center gap-2 text-sm text-rosookh-textMuted cursor-pointer">
                    <input type="checkbox" id="repeat-mode" class="w-4 h-4 text-rosookh-primary border-rosookh-border rounded focus:ring-rosookh-primary">
                    تكرار الآية (3 مرات)
                </label>
                <button type="button" id="finish-session" class="btn btn-primary ms-auto">حفظ الجلسة وإنهاؤها</button>
            </div>
            <p class="text-xs text-rosookh-textMuted mt-3">حدّد لكل آية «حفظت» أو «تحتاج مراجعة» ثم اضغط «حفظ الجلسة» — تُسجَّل الجلسة وتتقدم خطتك تلقائياً. وعند الوصول لآخر آية يتحول زر «التالي» إلى ✓ لإنهاء الجلسة.</p>
        </div>

        <!-- Ayahs -->
        <div class="card overflow-hidden">
            <div class="p-4 border-b border-rosookh-border flex items-center justify-between bg-rosookh-secondary/30">
                <h2 class="font-heading text-lg text-rosookh-text">جلسة الحفظ</h2>
                <div class="flex items-center gap-4 text-sm text-rosookh-textMuted">
                    <span id="current-ayah-indicator">آية 1 من {{ $ayahs->count() }}</span>
                    <button id="prev-ayah" class="p-2 rounded-lg bg-rosookh-border hover:bg-rosookh-border/80 transition-colors disabled:opacity-50" disabled aria-label="السابقة">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                    <button id="next-ayah" class="p-2 rounded-lg bg-rosookh-border hover:bg-rosookh-border/80 transition-colors" aria-label="التالية">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                </div>
            </div>

            <div class="divide-y divide-rosookh-border/50" id="ayahs-container">
                @foreach ($ayahs as $index => $ayah)
                    <article class="ayah-slide p-6 {{ $index === 0 ? '' : 'hidden' }}"
                             data-index="{{ $index }}"
                             data-ayah-id="{{ $ayah->id }}"
                             data-ayah-number="{{ $ayah->number_in_surah }}">
                        <!-- Ayah Header -->
                        <div class="flex items-center justify-between mb-4">
                            <span class="px-3 py-1 bg-rosookh-primary/10 text-rosookh-primary rounded-full text-sm font-medium">
                                آية {{ $ayah->number_in_surah }}
                            </span>
                            @if ($ayah->sajdah)
                                <span class="px-3 py-1 bg-rosookh-leaf/10 text-rosookh-leaf rounded-full text-sm font-medium">سجدة</span>
                            @endif
                        </div>

                        <!-- Quran Text -->
                        <div class="quran-text-large text-center my-8 leading-loose" dir="rtl" id="ayah-text-{{ $index }}">
                            {{ $ayah->text_uthmani }}
                        </div>

                        <!-- Audio Controls -->
                        <div class="flex items-center justify-center gap-4 mb-6">
                            <button class="ayah-play-btn p-3 rounded-full bg-rosookh-primary text-white hover:bg-rosookh-primary/90 transition-colors shadow-lg"
                                    data-ayah-id="{{ $ayah->id }}"
                                    aria-label="تشغيل الآية">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </button>
                            <button class="ayah-repeat-btn p-3 rounded-full bg-rosookh-secondary/50 hover:bg-rosookh-primary hover:text-white transition-colors"
                                    data-ayah-id="{{ $ayah->id }}"
                                    aria-label="تكرار 3 مرات">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                <span class="sr-only">تكرار</span>
                            </button>
                            <button class="ayah-copy-btn p-3 rounded-full bg-rosookh-secondary/50 hover:bg-rosookh-sage/12 hover:text-rosookh-sage transition-colors"
                                    data-ayah-text="{{ $ayah->text_uthmani }}"
                                    aria-label="نسخ الآية">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                            </button>
                        </div>

                        <x-quran.tafsir :entry="$ayah->tafsirFor('adult')" />

                        <!-- Actions -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-4 border-t border-rosookh-border/50">
                            <button class="ayah-status-btn btn-secondary text-sm py-2"
                                    data-status="memorized"
                                    data-ayah-index="{{ $index }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                حفظت
                            </button>
                            <button class="ayah-status-btn btn-outline text-sm py-2"
                                    data-status="needs_review"
                                    data-ayah-index="{{ $index }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                تحتاج مراجعة
                            </button>
                            <button class="ayah-status-btn btn-outline text-sm py-2 text-rosookh-blush border-rosookh-blush/40 hover:bg-rosookh-blush/10"
                                    data-status="skipped"
                                    data-ayah-index="{{ $index }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                تخطي
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <!-- فشل الحفظ: يظهر إن لم تُحفظ الجلسة كاملة -->
        <div id="session-save-error" class="hidden card p-4 mb-4 border border-red-300 bg-red-50 text-red-700 text-sm" role="alert"></div>

        <!-- Session Complete -->
        <div id="session-complete" class="hidden card p-8 text-center">
            <svg class="w-20 h-20 mx-auto text-rosookh-leaf mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <h2 class="font-heading text-2xl text-rosookh-text mb-2">أحسنت! أنجزت آيات المهمة</h2>
            <p class="text-rosookh-textMuted mb-2">{{ $planItem->surah->name_ar }} — الآيات {{ $planItem->ayah_start }}–{{ $planItem->ayah_end }} ({{ $ayahs->count() }} آية)</p>
            <p class="text-rosookh-textMuted mb-6">حفظت <span id="session-memorized-count" class="font-bold text-rosookh-leaf">0</span> آية، <span id="session-review-count" class="font-bold text-rosookh-primary">0</span> تحتاج مراجعة</p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="{{ route('adult.recite.show', ['session' => 'new', 'plan_item' => $planItem->id]) }}" class="btn-primary">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                    ابدأ التسميع
                </a>
                <a href="{{ route('adult.plan.show', $planItem->plan) }}" class="btn-outline">
                    العودة للخطة
                </a>
            </div>
        </div>
    </div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const slides = document.querySelectorAll('.ayah-slide');
    const totalSlides = slides.length;
    let currentSlide = 0;
    let memorizedCount = 0;
    let needsReviewCount = 0;
    const statusMap = {}; // index -> status

    const audio = new Audio();

    // تحميل صوت الآية الأولى مسبقاً حتى يكون أول ضغط فورياً
    (() => {
        const first = document.querySelector('[data-ayah-id]');
        if (!first) return;
        const reciterEl = document.getElementById('reciter-select');
        const reciter = reciterEl ? reciterEl.value : '';
        fetch(`/api/quran/audio/${first.dataset.ayahId}${reciter ? '/' + reciter : ''}`)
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

    let repeatMode = false;
    let autoPlay = false;
    let repeatCount = 0;
    let sessionFinished = false;
    let audioBtn = null;

    // DOM Elements
    const progressBar = document.getElementById('progress-bar');
    const progressText = document.getElementById('progress-text');
    const currentIndicator = document.getElementById('current-ayah-indicator');
    const prevBtn = document.getElementById('prev-ayah');
    const nextBtn = document.getElementById('next-ayah');
    const sessionComplete = document.getElementById('session-complete');
    const reciterSelect = document.getElementById('reciter-select');
    const scriptSelect = document.getElementById('script-select');
    const autoPlayCheck = document.getElementById('auto-play');
    const repeatCheck = document.getElementById('repeat-mode');

    // الجلسة: تُنشأ عند فتح الصفحة ثم تُحفظ الحالات عبر واجهة البرمجة
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const planItemId = {{ $planItem->id }};
    let sessionId = null;
    let sessionPromise = null;

    function ensureSession() {
        if (sessionId) return Promise.resolve(sessionId);
        if (!sessionPromise) {
            sessionPromise = fetch('/api/memorize/start', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ plan_item_id: planItemId })
            })
                .then(r => r.json())
                .then(data => { sessionId = data?.session?.id ?? null; return sessionId; })
                .catch(err => { console.error('Session start error:', err); return null; });
        }
        return sessionPromise;
    }

    // وعود حفظ الحالات: الإنهاء ينتظرها كلها، فلا تُقفل الجلسة قبل وصول الآيات
    const pendingSaves = [];

    function saveAyahStatus(index, status) {
        const promise = (async () => {
            const id = await ensureSession();
            if (!id) throw new Error('no session');
            const ayahId = slides[index]?.dataset.ayahId;
            if (!ayahId) return;

            const res = await fetch('/api/memorize/ayah-status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ session_id: id, ayah_id: ayahId, status, is_perfect: status === 'memorized' })
            });

            if (!res.ok) throw new Error('status save failed');
        })();

        pendingSaves.push(promise);
        promise.catch(err => console.error('Status save error:', err));

        return promise;
    }

    async function finishSession() {
        if (sessionFinished) return;
        sessionFinished = true;

        audio.pause();
        audio.currentTime = 0;
        resetAudioBtn();

        const statuses = Object.values(statusMap);
        const memorized = statuses.filter(s => s === 'memorized').length;
        const needsReview = statuses.length - memorized;

        document.getElementById('session-memorized-count').textContent = memorized;
        document.getElementById('session-review-count').textContent = needsReview;

        // انتظر كل حفظات الحالات قبل إقفال الجلسة
        const results = await Promise.allSettled(pendingSaves);
        const saveFailed = results.some(r => r.status === 'rejected');

        let completeFailed = false;
        const id = await ensureSession();

        if (id) {
            try {
                const res = await fetch('/api/memorize/complete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    // العدّادات تُحسب في الخادم من سجل الآيات، فلا نرسلها من هنا
                    body: JSON.stringify({ session_id: id })
                });
                completeFailed = !res.ok;
            } catch (err) {
                console.error('Session complete error:', err);
                completeFailed = true;
            }
        } else {
            completeFailed = true;
        }

        if (saveFailed || completeFailed) {
            sessionFinished = false;
            const box = document.getElementById('session-save-error');
            box.textContent = 'ما انحفظت الجلسة كاملة. تأكد من الاتصال، ثم اضغط «إنهاء الجلسة» مرة ثانية.';
            box.classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });

            return;
        }

        document.getElementById('session-save-error').classList.add('hidden');
        sessionComplete.classList.remove('hidden');
        document.getElementById('ayahs-container').classList.add('hidden');
        document.getElementById('finish-session').classList.add('hidden');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    document.getElementById('finish-session').addEventListener('click', finishSession);
    ensureSession();

    // Update UI
    function updateUI() {
        const isLast = currentSlide === totalSlides - 1;

        progressBar.style.width = `${((currentSlide + 1) / totalSlides) * 100}%`;
        progressText.textContent = `${Math.round(((currentSlide + 1) / totalSlides) * 100)}%`;
        currentIndicator.textContent = isLast
            ? `آية ${currentSlide + 1} من ${totalSlides} — الأخيرة ✓`
            : `آية ${currentSlide + 1} من ${totalSlides}`;

        prevBtn.disabled = currentSlide === 0;

        // في آخر آية يتحول الزر إلى «إنهاء الجلسة» بدل أن يتعطل بلا أي استجابة
        nextBtn.disabled = false;
        nextBtn.innerHTML = isLast
            ? '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>'
            : '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>';
        nextBtn.setAttribute('aria-label', isLast ? 'إنهاء الجلسة' : 'التالية');
        nextBtn.title = isLast ? 'أنجزت الآيات — إنهاء الجلسة' : 'الآية التالية';
        nextBtn.classList.toggle('bg-rosookh-leaf', isLast);
        nextBtn.classList.toggle('text-white', isLast);
        nextBtn.classList.toggle('bg-rosookh-border', !isLast);

        // Hide all slides, show current
        slides.forEach((slide, i) => {
            slide.classList.toggle('hidden', i !== currentSlide);
        });

        // Update status buttons
        updateStatusButtons();
    }

    function updateStatusButtons() {
        const status = statusMap[currentSlide];
        document.querySelectorAll('.ayah-status-btn').forEach(btn => {
            btn.classList.remove('bg-rosookh-leaf/15', 'text-rosookh-leaf', 'border-rosookh-leaf/30',
                               'bg-rosookh-primary/15', 'text-rosookh-primary', 'border-rosookh-primary/35',
                               'bg-rosookh-blush/15', 'text-rosookh-blush', 'border-rosookh-blush/40');
            btn.classList.add('btn-outline');
        });

        if (status) {
            const activeBtn = document.querySelector(`.ayah-status-btn[data-status="${status}"][data-ayah-index="${currentSlide}"]`);
            if (activeBtn) {
                activeBtn.classList.remove('btn-outline');
                if (status === 'memorized') activeBtn.classList.add('bg-rosookh-leaf/15', 'text-rosookh-leaf', 'border-rosookh-leaf/30');
                if (status === 'needs_review') activeBtn.classList.add('bg-rosookh-primary/15', 'text-rosookh-primary', 'border-rosookh-primary/35');
                if (status === 'skipped') activeBtn.classList.add('bg-rosookh-blush/15', 'text-rosookh-blush', 'border-rosookh-blush/40');
            }
        }
    }

    // ===== تشغيل الآية مع زر إيقاف =====
    const AYAH_PLAY_ICON = '<svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>';
    const AYAH_STOP_ICON = '<svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12"/></svg>';

    function resetAudioBtn() {
        document.querySelectorAll('.ayah-play-btn').forEach(btn => {
            btn.innerHTML = AYAH_PLAY_ICON;
            btn.setAttribute('aria-label', 'تشغيل الآية');
        });
        document.querySelectorAll('.ayah-play-btn, .ayah-repeat-btn').forEach(btn => {
            btn.classList.remove('ring-2', 'ring-offset-2', 'ring-rosookh-leaf');
        });
        audioBtn = null;
    }

    async function playAyah(ayahId, isRepeat = false, btn = null) {
        const reciter = reciterSelect.value;

        try {
            const response = await fetch(`/api/quran/audio/${ayahId}/${reciter}`);
            const data = await response.json();
            if (data?.file_path) {
                audio.pause();
                resetAudioBtn();

                audio.src = data.file_path;
                repeatCount = isRepeat ? 3 : 1;
                await audio.play();

                if (btn) {
                    audioBtn = btn;
                    btn.classList.add('ring-2', 'ring-offset-2', 'ring-rosookh-leaf');
                    if (!isRepeat) {
                        btn.innerHTML = AYAH_STOP_ICON;
                        btn.setAttribute('aria-label', 'إيقاف الآية');
                    }
                }
            }
        } catch (err) {
            console.error('Audio error:', err);
        }
    }

    // Audio ended handler
    audio.onended = () => {
        if (repeatCount > 1) {
            repeatCount--;
            audio.play();
            return;
        }

        resetAudioBtn();

        if (autoPlay && currentSlide < totalSlides - 1) {
            nextSlide();
        }
    };

    audio.addEventListener('pause', () => {
        // قد يصل حدث الإيقاف متأخراً بعد بدء آية جديدة — لا نمسح زرها حينها
        if (audio.paused && audioBtn) resetAudioBtn();
    });

    // Navigation
    function nextSlide() {
        if (currentSlide < totalSlides - 1) {
            currentSlide++;
            updateUI();
            if (autoPlay) {
                const slide = slides[currentSlide];
                const ayahId = slide.dataset.ayahId;
                playAyah(ayahId);
            }
        } else {
            // آخر آية: زر «التالي» يُنهي الجلسة ويعرض ملخص ما أنجزته
            finishSession();
        }
    }

    function prevSlide() {
        if (currentSlide > 0) {
            currentSlide--;
            updateUI();
        }
    }

    function checkComplete() {
        const allStatused = Object.keys(statusMap).length === totalSlides;
        if (allStatused) {
            setTimeout(finishSession, 400);
        }
    }

    // Event Listeners
    nextBtn.addEventListener('click', nextSlide);
    prevBtn.addEventListener('click', prevSlide);

    // Keyboard navigation
    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight' || e.key === ' ') nextSlide();
        if (e.key === 'ArrowLeft') prevSlide();
    });

    // Status buttons
    document.querySelectorAll('.ayah-status-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const status = btn.dataset.status;
            const index = parseInt(btn.dataset.ayahIndex);
            statusMap[index] = status;
            memorizedCount = Object.values(statusMap).filter(s => s === 'memorized').length;
            needsReviewCount = Object.values(statusMap).filter(s => s === 'needs_review').length;
            saveAyahStatus(index, status);
            updateStatusButtons();
            // Auto-advance after marking
            if (index === currentSlide && currentSlide < totalSlides - 1) {
                nextSlide();
            }
            checkComplete();
        });
    });

    // Play buttons — الضغط مرة ثانية يوقف الصوت
    document.querySelectorAll('.ayah-play-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (audioBtn === btn && !audio.paused) {
                audio.pause();
                audio.currentTime = 0;
                resetAudioBtn();
                return;
            }

            playAyah(btn.dataset.ayahId, false, btn);
        });
    });

    // Repeat buttons — الضغط أثناء التشغيل يوقف التكرار
    document.querySelectorAll('.ayah-repeat-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (audioBtn === btn && !audio.paused) {
                audio.pause();
                audio.currentTime = 0;
                resetAudioBtn();
                return;
            }

            playAyah(btn.dataset.ayahId, true, btn);
        });
    });

    // Copy buttons
    document.querySelectorAll('.ayah-copy-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            navigator.clipboard.writeText(btn.dataset.ayahText);
            btn.innerHTML = '<svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>';
            setTimeout(() => {
                btn.innerHTML = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>';
            }, 1500);
        });
    });

    // Reciter/Script change
    [reciterSelect, scriptSelect].forEach(select => {
        select.addEventListener('change', () => {
            audio.pause();
            audio.currentTime = 0;
        });
    });

    autoPlayCheck.addEventListener('change', () => {
        autoPlay = autoPlayCheck.checked;
    });

    repeatCheck.addEventListener('change', () => {
        repeatMode = repeatCheck.checked;
    });

    // Initial
    updateUI();
});
</script>
@endpush

</x-layouts.adult>
