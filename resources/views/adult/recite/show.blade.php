<x-layouts.adult>
    <style>
        .recite-word { display: inline-block; padding: 0 .18rem; border-radius: .4rem; transition: filter .25s ease, opacity .25s ease, color .25s ease, background-color .25s ease; }
        .recite-word.is-hidden { filter: blur(7px); opacity: .3; user-select: none; }
        .recite-word.is-ok { color: var(--color-rosookh-leaf, #a8c686); }
        .recite-word.is-bad { color: #fff; background-color: rgba(217, 106, 106, .35); animation: recite-word-shake .35s ease; }
        @keyframes recite-word-shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-3px); }
            75% { transform: translateX(3px); }
        }
    </style>

    <div class="space-y-6">
        <!-- Header -->
        <div class="card p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
                <div>
                    <h1 class="font-heading text-2xl text-rosookh-text">التسميع الذاتي</h1>
                    <p class="text-rosookh-textMuted">اضغط المايك وسمّع بصوتك — الكلمات التي تقولها تظهر فوراً، وما سمّعته يبقى محفوظاً حتى عند رجوعك</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-3 py-1 bg-rosookh-secondary/50 text-rosookh-text rounded-full text-sm font-medium">
                        {{ $ayahs->count() }} آية
                    </span>
                    <select id="reciter-select" class="input w-auto">
                        @foreach ($recitations as $recitation)
                            <option value="{{ $recitation->slug }}" {{ $recitation->is_default ? 'selected' : '' }}>
                                {{ $recitation->name_ar }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Progress -->
            <div class="mb-4">
                <div class="flex justify-between text-sm text-rosookh-textMuted mb-1">
                    <span>التقدم</span>
                    <span id="progress-text">1 من {{ $ayahs->count() }}</span>
                </div>
                <div class="w-full h-2 bg-rosookh-border rounded-full overflow-hidden">
                    <div id="progress-bar" class="h-full bg-rosookh-primary rounded-full transition-all duration-300" style="width: {{ 100 / max(1, $ayahs->count()) }}%"></div>
                </div>
            </div>

        <!-- Ayah Cards -->
        <div class="card overflow-hidden">
            <div class="divide-y divide-rosookh-border/50" id="recite-container">
                @foreach ($ayahs as $index => $ayah)
                    <article class="recite-ayah p-6 {{ $index === 0 ? '' : 'hidden' }}"
                             data-index="{{ $index }}"
                             data-ayah-id="{{ $ayah->id }}"
                             data-ayah-number="{{ $ayah->number_in_surah }}">
                        <!-- Ayah Header -->
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-lg bg-rosookh-primary/10 flex items-center justify-center text-rosookh-primary font-bold">
                                    {{ $ayah->number_in_surah }}
                                </span>
                                <div>
                                    <p class="font-medium text-rosookh-text">{{ $surah->name_ar }}</p>
                                    <p class="text-sm text-rosookh-textMuted">صفحة {{ $ayah->page_number }} • جزء {{ $ayah->juz_number }}</p>
                                </div>
                            </div>
                            @if ($ayah->sajdah)
                                <span class="px-3 py-1 bg-rosookh-leaf/10 text-rosookh-leaf rounded-full text-sm font-medium">سجدة</span>
                            @endif
                        </div>

                        <!-- Hidden Text Area -->
                        <div class="mb-6">
                            <label class="block text-sm text-rosookh-textMuted mb-2">النص المخفي (اضغط للكشف)</label>
                            <div id="hidden-text-{{ $index }}" class="quran-text-large text-center p-8 bg-rosookh-secondary/30 rounded-xl cursor-pointer transition-all duration-200 hover:bg-rosookh-secondary/50 relative overflow-hidden"
                                 data-ayah-text="{{ $ayah->text_uthmani }}"
                                 data-revealed="false">
                                <div class="hidden-text-overlay absolute inset-0 bg-rosookh-secondary/30 flex items-center justify-center">
                                    <div class="flex flex-col items-center gap-3 text-rosookh-textMuted">
                                        <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        <span class="text-lg font-medium">اضغط لإظهار الآية</span>
                                        <span class="text-sm">(أو اضغط مساحة)</span>
                                    </div>
                                </div>
                                <div class="actual-text hidden" dir="rtl">
                                    @foreach (preg_split('/\s+/u', trim($ayah->text_uthmani)) as $word)
                                        <span class="recite-word is-hidden">{{ $word }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Audio Player -->
                        <div class="flex items-center justify-center gap-4 mb-6">
                            <button class="recite-play-btn p-3 rounded-full bg-rosookh-primary text-white hover:bg-rosookh-primary/90 transition-colors shadow-lg"
                                    data-ayah-id="{{ $ayah->id }}"
                                    aria-label="استمع للآية">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </button>
                            <button class="recite-mic-btn p-3 rounded-full bg-rosookh-blush/15 text-rosookh-blush hover:bg-rosookh-blush/20 transition-colors"
                                    data-ayah-index="{{ $index }}"
                                    title="سمّع بصوتك — يظهر ما تقوله"
                                    aria-label="تسميع الآية بالميكروفون">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a5.5 5.5 0 005.5-5.5V6a5.5 5.5 0 00-11 0v7a5.5 5.5 0 005.5 5.5z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M5 12v.5a7 7 0 0014 0V12M12 19.5V22"></path></svg>
                                <span class="sr-only">سمّع بصوتك</span>
                            </button>
                        </div>

                        <p class="recite-heard text-center text-sm text-rosookh-textMuted min-h-[1.5rem] mb-4" data-index="{{ $index }}"></p>

                        <!-- Self-Assessment -->
                        <div class="pt-4 border-t border-rosookh-border/50">
                            <p class="text-sm text-rosookh-textMuted mb-3">كيف كان أداؤك؟</p>
                            <div class="flex gap-3">
                                <button class="recite-rating-btn flex-1 py-3 rounded-xl border-2 border-rosookh-leaf/30 text-rosookh-leaf hover:bg-rosookh-leaf/10 transition-all font-medium"
                                        data-rating="perfect"
                                        data-ayah-index="{{ $index }}">
                                    <div class="flex flex-col items-center gap-1">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        <span>ممتاز</span>
                                        <span class="text-xs">بدون أخطاء</span>
                                    </div>
                                </button>
                                <button class="recite-rating-btn flex-1 py-3 rounded-xl border-2 border-rosookh-primary/35 text-rosookh-primary hover:bg-rosookh-primary/10 transition-all font-medium"
                                        data-rating="good"
                                        data-ayah-index="{{ $index }}">
                                    <div class="flex flex-col items-center gap-1">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                                        <span>جيد</span>
                                        <span class="text-xs">خطأ بسيط</span>
                                    </div>
                                </button>
                                <button class="recite-rating-btn flex-1 py-3 rounded-xl border-2 border-rosookh-blush/40 text-rosookh-blush hover:bg-rosookh-blush/10 transition-all font-medium"
                                        data-rating="needs_work"
                                        data-ayah-index="{{ $index }}">
                                    <div class="flex flex-col items-center gap-1">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        <span>يحتاج عمل</span>
                                        <span class="text-xs">عدة أخطاء</span>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Navigation -->
                        <div class="flex justify-between mt-6 pt-4 border-t border-rosookh-border/50">
                            <button class="recite-prev-btn btn-secondary {{ $index === 0 ? 'hidden' : '' }}"
                                    data-index="{{ $index - 1 }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                السابقة
                            </button>
                            <div class="text-sm text-rosookh-textMuted">
                                آية {{ $index + 1 }} من {{ $ayahs->count() }}
                            </div>
                            @if ($index === $ayahs->count() - 1)
                                <button class="recite-finish-btn btn-primary">
                                    إنهاء التسميع
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                </button>
                            @else
                                <button class="recite-next-btn btn-primary" data-index="{{ $index + 1 }}">
                                    التالية
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <!-- Completion Summary -->
        <div id="recite-complete" class="hidden card p-8 text-center">
            <svg class="w-20 h-20 mx-auto text-rosookh-primary mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <h2 class="font-heading text-2xl text-rosookh-text mb-2">أتممت خطة اليوم!</h2>
            <p id="completion-message" class="text-rosookh-text mb-3"></p>
            <p id="completion-review" class="text-sm text-rosookh-blush mb-3 hidden"></p>
            <p class="text-rosookh-textMuted mb-6">
                ممتاز: <span id="perfect-count" class="font-bold text-rosookh-leaf">0</span> |
                جيد: <span id="good-count" class="font-bold text-rosookh-primary">0</span> |
                يحتاج عمل: <span id="needs-work-count" class="font-bold text-rosookh-blush">0</span>
            </p>
            <div class="flex flex-wrap justify-center gap-3">
                <button id="save-session" class="btn-primary">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                    حفظ الجلسة
                </button>
                <button id="back-to-ayahs" type="button" class="btn-outline">العودة للآيات وتعديل التقييم</button>
                <a href="{{ route('adult.dashboard') }}" class="btn-outline">العودة للرئيسية</a>
            </div>
        </div>
    </div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const slides = document.querySelectorAll('.recite-ayah');
    const totalSlides = slides.length;
    let currentSlide = 0;
    const ratings = {}; // index -> {rating, revealed}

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

    // DOM
    const progressBar = document.getElementById('progress-bar');
    const progressText = document.getElementById('progress-text');
    const completeDiv = document.getElementById('recite-complete');

    // جلسة التسميع: تُنشأ عند فتح الصفحة وتُحفظ نتائجها عند الضغط على «حفظ الجلسة»
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let reciteSessionId = null;
    let reciteSessionPromise = null;

    function startReciteSession() {
        if (reciteSessionId) return Promise.resolve(reciteSessionId);
        if (reciteSessionPromise) return reciteSessionPromise;

        reciteSessionPromise = fetch('/api/recite/start', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({
                surah_id: {{ $surah->id }},
                ayah_start: {{ $ayahs->first()->number_in_surah ?? 1 }},
                ayah_end: {{ $ayahs->last()->number_in_surah ?? 1 }}
            })
        })
            .then(r => {
                if (!r.ok) throw new Error(`Recitation session request failed (${r.status})`);
                return r.json();
            })
            .then(data => {
                reciteSessionId = data?.session?.id ?? null;
                if (!reciteSessionId) throw new Error('The recitation session was not created.');
                return reciteSessionId;
            })
            .catch(err => {
                reciteSessionPromise = null;
                console.error('Recite session error:', err);
                return null;
            });

        return reciteSessionPromise;
    }

    const reciteSessionReady = startReciteSession();
    const saveSessionButton = document.getElementById('save-session');
    if (saveSessionButton) {
        saveSessionButton.disabled = true;
        saveSessionButton.dataset.readyLabel = saveSessionButton.textContent.trim();
        saveSessionButton.textContent = 'جاري تجهيز الجلسة…';
        reciteSessionReady.then(sessionId => {
            if (!sessionId) {
                saveSessionButton.textContent = 'تعذر تجهيز الجلسة — أعد المحاولة';
                return;
            }

            saveSessionButton.disabled = false;
            saveSessionButton.textContent = saveSessionButton.dataset.readyLabel || 'حفظ الجلسة';
        });
    }

    function updateProgress() {
        progressBar.style.width = `${((currentSlide + 1) / totalSlides) * 100}%`;
        progressText.textContent = `${currentSlide + 1} من ${totalSlides}`;

        slides.forEach((slide, i) => {
            slide.classList.toggle('hidden', i !== currentSlide);
        });

        // Update nav buttons
        document.querySelectorAll('.recite-prev-btn').forEach(btn => {
            btn.classList.toggle('hidden', parseInt(btn.dataset.index) < 0);
        });
        document.querySelectorAll('.recite-next-btn').forEach(btn => {
            btn.classList.toggle('hidden', parseInt(btn.dataset.index) >= totalSlides);
        });
    }

    // Reveal hidden text
    document.querySelectorAll('[data-revealed]').forEach(el => {
        el.addEventListener('click', () => {
            if (el.dataset.revealed === 'false') {
                el.dataset.revealed = 'true';
                el.querySelector('.hidden-text-overlay').classList.add('hidden');
                el.querySelector('.actual-text').classList.remove('hidden');
                el.classList.remove('bg-rosookh-secondary/30', 'hover:bg-rosookh-secondary/50');
                el.classList.add('card', 'border', 'border-rosookh-border');
            }
        });
    });

    // Keyboard: Space to reveal
    document.addEventListener('keydown', (e) => {
        if (e.code === 'Space' && e.target === document.body) {
            e.preventDefault();
            const current = slides[currentSlide];
            const hiddenEl = current.querySelector('[data-revealed]');
            if (hiddenEl && hiddenEl.dataset.revealed === 'false') {
                hiddenEl.click();
            }
        }
    });

    // Navigation
    document.querySelectorAll('.recite-next-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            stopMic();
            if (currentSlide < totalSlides - 1) {
                currentSlide = parseInt(btn.dataset.index);
                updateProgress();
            } else {
                showComplete();
            }
        });
    });

    document.querySelectorAll('.recite-prev-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            stopMic();
            if (currentSlide > 0) {
                currentSlide = parseInt(btn.dataset.index);
                updateProgress();
            }
        });
    });

    // إنهاء التسميع: يعرض ملخص خطة اليوم حسب تقييمك لكل آية
    document.querySelectorAll('.recite-finish-btn').forEach(btn => {
        btn.addEventListener('click', () => showComplete());
    });

    // Keyboard nav
    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') {
            if (currentSlide < totalSlides - 1) {
                stopMic();
                currentSlide++;
                updateProgress();
            } else {
                showComplete();
            }
        }
        if (e.key === 'ArrowLeft' && currentSlide > 0) {
            stopMic();
            currentSlide--;
            updateProgress();
        }
    });

    // Play audio — الضغط مرة ثانية على نفس الآية يوقف الصوت
    const PLAY_ICON = '<svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>';
    const STOP_ICON = '<svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12"/></svg>';
    let playingBtn = null;

    function resetPlayingBtn() {
        if (playingBtn) {
            playingBtn.innerHTML = PLAY_ICON;
            playingBtn.setAttribute('aria-label', 'استمع للآية');
            playingBtn = null;
        }
    }

    audio.addEventListener('ended', resetPlayingBtn);
    audio.addEventListener('pause', () => {
        // قد يصل حدث الإيقاف متأخراً بعد بدء آية جديدة — لا نمسح زرها حينها
        if (audio.paused) resetPlayingBtn();
    });

    document.querySelectorAll('.recite-play-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (playingBtn === btn && !audio.paused) {
                audio.pause();
                audio.currentTime = 0;
                resetPlayingBtn();
                return;
            }

            const ayahId = btn.dataset.ayahId;
            const reciter = document.getElementById('reciter-select').value;

            try {
                const response = await fetch(`/api/quran/audio/${ayahId}/${reciter}`);
                const data = await response.json();
                if (data?.file_path) {
                    resetPlayingBtn();
                    audio.src = data.file_path;
                    await audio.play();
                    btn.innerHTML = STOP_ICON;
                    btn.setAttribute('aria-label', 'إيقاف الآية');
                    playingBtn = btn;
                }
            } catch (err) {
                console.error('Audio error:', err);
            }
        });
    });

    // Rating buttons
    document.querySelectorAll('.recite-rating-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const index = parseInt(btn.dataset.ayahIndex);
            const rating = btn.dataset.rating;

            ratings[index] = rating;

            // Visual feedback
            document.querySelectorAll(`.recite-rating-btn[data-ayah-index="${index}"]`).forEach(b => {
                b.classList.remove('border-2', 'ring-2', 'ring-offset-2');
                b.classList.add('opacity-50');
            });
            btn.classList.remove('opacity-50');
            btn.classList.add('border-2', 'ring-2', 'ring-offset-2');
            if (rating === 'perfect') btn.classList.add('ring-rosookh-leaf');
            if (rating === 'good') btn.classList.add('ring-rosookh-primary');
            if (rating === 'needs_work') btn.classList.add('ring-rosookh-blush');

            checkComplete();
        });
    });

    // ===== التسميع الصوتي: يظهر ما تقوله كلمة كلمة =====
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    const DISCONNECTED = ['الم', 'المص', 'المر', 'كهيعص', 'طه', 'طسم', 'طس', 'يس', 'ص', 'حم', 'عسق', 'حمعسق', 'ق', 'ن'];

    const slideWords = [];
    const mistakesBySlide = {};

    slides.forEach((slide, index) => {
        const list = [];

        slide.querySelectorAll('.recite-word').forEach(span => {
            const norm = normalizeArabic(span.textContent);

            if (norm && !DISCONNECTED.includes(norm)) {
                list.push({ span, norm });
            } else {
                span.classList.remove('is-hidden');
                span.classList.add('is-ok');
            }
        });

        slideWords[index] = list;
    });

    let listening = false;
    let recognition = null;
    let activeMicIndex = null;
    let pointer = 0;
    let attempts = 0;
    let interimConsumed = new Map();
    let restartTimer = null;
    let restartFailures = 0;
    let lastHeardAt = Date.now();

    const STORAGE_KEY = 'rosookh.recite.{{ $planItem?->id ?? 's'.$surah->id }}';
    // نطاق الحفظ: مفتاح الخطة أو السورة، حتى لا يُطبَّق محفوظ نطاق آخر (خطة ثانية
    // لنفس السورة) على آيات هذه الصفحة.
    const SYNC_SCOPE = STORAGE_KEY;
    let savedRevealed = {};
    let savedAt = 0;

    // تقدّم التسميع محفوظ على الحساب: localStorage يسرّع العرض، والخادم يجعل
    // نفس الحفظ يظهر في أي متصفح يفتح به المستخدم حسابه.
    const progressUrl = @json(route('api.tasmee.progress.show', $surah));
    const progressStoreUrl = @json(route('api.tasmee.progress.store', $surah));

    // تفريغ صوتي بديل على السيرفر: يُستخدم تلقائياً إذا لم يرجع محرك المتصفح كلمة
    const sttUrl = @json(route('api.tasmee.stt'));
    let syncTimer = null;
    let syncPending = null;

    function flushSync() {
        if (!syncPending) return Promise.resolve();

        const body = syncPending;
        syncPending = null;
        clearTimeout(syncTimer);
        syncTimer = null;

        return fetch(progressStoreUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ payload: { recite: body } }),
            keepalive: true,
        }).then(response => {
            if (!response.ok) throw new Error(`Recitation progress save failed (${response.status})`);
        }).catch(() => {
            syncPending = syncPending || body;
            clearTimeout(syncTimer);
            syncTimer = setTimeout(flushSync, 1500);
        });
    }

    function queueSync() {
        syncPending = { revealed: { ...savedRevealed }, at: savedAt, scope: SYNC_SCOPE };
        clearTimeout(syncTimer);
        syncTimer = setTimeout(flushSync, 2000);
    }

    window.addEventListener('pagehide', flushSync);

    function loadSaved() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            const saved = raw ? JSON.parse(raw) : null;
            savedRevealed = saved?.revealed && typeof saved.revealed === 'object' ? saved.revealed : {};
            savedAt = Number(saved?.at) || 0;
        } catch (error) {
            savedRevealed = {};
            savedAt = 0;
        }
    }

    function saveSaved() {
        savedAt = Date.now();

        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({ revealed: savedRevealed, at: savedAt }));
        } catch (error) {
            // تجاهل
        }

        queueSync();
    }

    // تقدّم محفوظ على الحساب من متصفح آخر يحلّ محل محفوظ هذا المتصفح إن كان أحدث
    function syncFromServer() {
        fetch(progressUrl, { headers: { 'Accept': 'application/json' } })
            .then(response => (response.ok ? response.json() : null))
            .then(data => {
                const remote = data?.payload?.recite;

                // محفوظ نطاق مختلف: لا نلمس محفوظ هذه الصفحة
                if (remote?.scope && remote.scope !== SYNC_SCOPE) {
                    return;
                }

                const remoteAt = Number(remote?.at) || 0;
                const remoteRevealed = remote?.revealed && typeof remote.revealed === 'object' ? remote.revealed : null;

                if (remoteRevealed && remoteAt > savedAt) {
                    savedRevealed = remoteRevealed;
                    savedAt = remoteAt;

                    try {
                        localStorage.setItem(STORAGE_KEY, JSON.stringify({ revealed: savedRevealed, at: savedAt }));
                    } catch (error) {
                        // تجاهل
                    }

                    applySavedReveals();
                } else if (savedAt > 0 && savedAt > remoteAt) {
                    // محفوظ هذا المتصفح أحدث — نرفعه للحساب حتى يراه المتصفح الثاني
                    queueSync();
                }
            })
            .catch(() => {});
    }

    function rememberReveal(index) {
        const list = slideWords[index] || [];
        let count = 0;

        list.forEach(word => {
            if (word.span.classList.contains('is-ok')) count++;
        });

        if (count > Number(savedRevealed[index] || 0)) {
            savedRevealed[index] = count;
            saveSaved();
        }
    }

    function applySavedReveals() {
        Object.keys(savedRevealed).forEach(key => {
            const index = Number(key);
            const list = slideWords[index] || [];
            const count = Math.min(Number(savedRevealed[key]) || 0, list.length);

            if (!slides[index] || count <= 0) return;

            revealAyahText(index);

            for (let i = 0; i < count; i++) {
                list[i].span.classList.remove('is-hidden', 'is-bad');
                list[i].span.classList.add('is-ok');
            }
        });
    }

    function normalizeArabic(input) {
        return (input || '')
            // الألف الخنجرية في الرسم العثماني (ٱلْعَـٰلَمِينَ) تُحفظ ألفاً حتى تطابق النطق
            .replace(/\u0670/g, '\u0627')
            .replace(/[\u0610-\u061A\u064B-\u065F\u06D6-\u06ED\u0640]/g, '')
            .replace(/[\u0671\u0623\u0625\u0622]/g, '\u0627')
            .replace(/\u0649/g, '\u064A')
            .replace(/\u0629/g, '\u0647')
            .replace(/\u0624/g, '\u0648')
            .replace(/\u0626/g, '\u064A')
            .replace(/\u0621/g, '')
            .replace(/[^\u0621-\u064A\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function levenshtein(a, b) {
        const m = a.length;
        const n = b.length;
        if (!m) return n;
        if (!n) return m;

        let previous = Array.from({ length: n + 1 }, (_, i) => i);

        for (let i = 1; i <= m; i++) {
            const current = [i];
            for (let j = 1; j <= n; j++) {
                current[j] = Math.min(
                    previous[j] + 1,
                    current[j - 1] + 1,
                    previous[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1)
                );
            }
            previous = current;
        }

        return previous[n];
    }

    // هيكل الكلمة بلا حروف المدّ: «الرحمن» و«الرحمان» يُنطقان مثل بعض
    function skeleton(word) {
        return word.replace(/[اوي]/g, '');
    }

    function isMatch(heard, expected) {
        if (!heard || !expected) return false;
        if (heard === expected) return true;
        if (expected.length < 3) return false;
        const allowed = expected.length >= 6 ? 2 : 1;

        if (levenshtein(heard, expected) <= allowed) return true;

        if (expected.length >= 4) {
            const heardRoot = skeleton(heard);
            const expectedRoot = skeleton(expected);

            if (heardRoot.length >= 3 && heardRoot === expectedRoot) return true;
        }

        return false;
    }

    function heardEl(index) {
        return document.querySelector(`.recite-heard[data-index="${index}"]`);
    }

    function revealAyahText(index) {
        const slide = slides[index];
        if (!slide) return;

        const box = slide.querySelector('[data-revealed]');
        if (box) {
            box.dataset.revealed = 'true';
            box.classList.remove('bg-rosookh-secondary/30', 'hover:bg-rosookh-secondary/50');
        }
        box?.querySelector('.hidden-text-overlay')?.classList.add('hidden');
        slide.querySelector('.actual-text')?.classList.remove('hidden');
    }

    function setMicButtonState(index, active) {
        const btn = slides[index]?.querySelector('.recite-mic-btn');
        if (!btn) return;

        btn.classList.toggle('bg-rosookh-blush', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('bg-rosookh-blush/15', !active);
        btn.classList.toggle('text-rosookh-blush', !active);
    }

    function completeAyah(index) {
        const slide = slides[index];
        const list = slideWords[index] || [];
        const heard = heardEl(index);

        list.forEach(word => {
            word.span.classList.remove('is-hidden', 'is-bad');
            word.span.classList.add('is-ok');
        });

        savedRevealed[index] = list.length;
        saveSaved();

        if (heard) {
            heard.textContent = 'ما شاء الله! أتممت الآية — انتقل للآية التالية أو أعدها.';
            heard.classList.remove('text-rosookh-textMuted');
            heard.classList.add('text-rosookh-leaf');
        }

        const rating = (mistakesBySlide[index] || 0) === 0 ? 'perfect' : 'good';
        slide?.querySelector(`.recite-rating-btn[data-rating="${rating}"]`)?.click();

        stopMic(false);
    }

    function acceptWord(entry) {
        entry.span.classList.remove('is-hidden', 'is-bad');
        entry.span.classList.add('is-ok');
    }

    // الكلمة التي فاتت ولم تُنطق (أو نطقها المتعرّف بشكل مختلف تماماً)
    function markMissed(entry) {
        entry.span.classList.remove('is-hidden');
        entry.span.classList.add('is-bad');
    }

    // قاعدة الالتقاط:
    //  - النتيجة المؤقتة لا تلوّن شيئاً بالأحمر ولا تحرّك المؤشر إلا عند تطابق.
    //  - لو لم تطابق الكلمة التالية أبحث عنها في الكلمات القادمة (٣ كلمات)،
    //    لأن المتعرّف كثيراً ما يدمج كلمة أو يقفزها؛ كانت الكلمة الواحدة تُحرّق
    //    بقية الآية فتصير كل الكلمات المقروءة بشكل صحيح حمراء.
    function consumeWords(heardWords, isFinal = true) {
        let processed = 0;
        const index = activeMicIndex;
        const list = slideWords[index] || [];
        const lastWord = heardWords[heardWords.length - 1];

        for (const word of heardWords) {
            if (!listening || index === null) break;
            if (pointer >= list.length) break;

            const current = list[pointer];
            const next = list[pointer + 1];

            if (isMatch(word, current.norm)) {
                processed++;
                acceptWord(current);
                pointer++;
                attempts = 0;
                rememberReveal(index);
            } else if (next && word === current.norm + next.norm) {
                // المتعرّف لصق كلمتين معاً — نقبلهما معاً
                processed++;
                acceptWord(current);
                acceptWord(next);
                pointer += 2;
                attempts = 0;
                rememberReveal(index);
            } else if (pointer > 0 && isMatch(word, list[0].norm)) {
                // بداية جديدة: قال أول كلمة في الآية — نرجع للبداية ونمسح ما بعدها
                processed++;
                pointer = 0;
                savedRevealed[index] = 0;
                saveSaved();

                list.forEach((entry, i) => {
                    if (i > 0) {
                        entry.span.classList.remove('is-ok', 'is-bad');
                        entry.span.classList.add('is-hidden');
                    }
                });

                acceptWord(list[0]);
                pointer = 1;
                attempts = 0;
                rememberReveal(index);
            } else if (pointer > 0 && isMatch(word, list[pointer - 1].norm)) {
                // تكرار للكلمة السابقة — نعدّه مستهلكاً حتى لا يُقارن من جديد بالكلمة التالية
                processed++;
                continue;
            } else if (!isFinal && word === lastWord) {
                // آخر كلمة في نتيجة مؤقتة قد تكون نصف منطوقة (ٱلْعَـٰلَمِينَ ← العالم) —
                // ننتظر النتيجة النهائية بدل أن نحسبها خطأً ونحرقها
                break;
            } else {
                // هل الكلمة التي سمعناها هي إحدى الكلمات القادمة؟ إذن ما قبلها فات
                let ahead = 0;

                for (let step = 1; step <= 3 && pointer + step < list.length; step++) {
                    if (isMatch(word, list[pointer + step].norm)) {
                        ahead = step;
                        break;
                    }
                }

                if (ahead > 0) {
                    processed++;

                    for (let step = 0; step < ahead; step++) {
                        markMissed(list[pointer + step]);
                        mistakesBySlide[index] = (mistakesBySlide[index] || 0) + 1;
                    }

                    pointer += ahead;
                    acceptWord(list[pointer]);
                    pointer++;
                    attempts = 0;
                    rememberReveal(index);
                } else if (!isFinal) {
                    // نتيجة مؤقتة غير مستقرة — لا نحكم عليها
                    processed++;
                    continue;
                } else {
                    // كلمة لم يفهمها المتعرّف: نتجاهلها ونبقي المؤشر مكانه
                    processed++;
                    attempts++;

                    if (attempts >= 2) {
                        const heard = heardEl(index);
                        if (heard) {
                            heard.textContent = `الكلمة المطلوبة: «${current.span.textContent}» — أعدها وأكمل.`;
                            heard.classList.add('text-rosookh-primary');
                        }
                    }

                    continue;
                }
            }

            if (pointer >= list.length) {
                completeAyah(index);
                break;
            }
        }

        return processed;
    }

    function consumeTranscript(text) {
        return consumeWords(normalizeArabic(text).split(' ').filter(Boolean));
    }

    function startMic(index) {
        if (!SR) {
            alert('التسميع الصوتي يحتاج متصفح Chrome (أو Edge) مع اتصال بالإنترنت. يمكنك كشف النص والتقييم يدوياً.');
            return;
        }

        stopMic();

        activeMicIndex = index;
        attempts = 0;
        mistakesBySlide[index] = 0;
        interimConsumed = new Map();

        audio.pause();
        revealAyahText(index);

        const list = slideWords[index] || [];
        let resumeFrom = Math.min(Number(savedRevealed[index] || 0), list.length);

        // لو كانت الآية محفوظة كاملة من محاولة سابقة، يبدأ الالتقاط من أولها
        // بدل أن يقف بعد آخر كلمة ولا يلتقط شيئاً
        if (resumeFrom >= list.length) {
            resumeFrom = 0;
            savedRevealed[index] = 0;
            saveSaved();
        }

        pointer = resumeFrom;

        list.forEach((word, i) => {
            word.span.classList.remove('is-bad');

            if (i < resumeFrom) {
                word.span.classList.remove('is-hidden');
                word.span.classList.add('is-ok');
            } else {
                word.span.classList.add('is-hidden');
            }
        });

        const heard = heardEl(index);
        if (heard) {
            heard.textContent = resumeFrom > 0
                ? 'أنا أسمعك… كمّل من الكلمة التي توقفت عندها (ما سمّعته سابقاً ظاهر)'
                : 'أنا أسمعك… اتلُ الآية بصوت واضح';
            heard.classList.remove('text-rosookh-leaf', 'text-rosookh-primary');
            heard.classList.add('text-rosookh-textMuted');
        }

        setMicButtonState(index, true);

        listening = true;
        restartFailures = 0;
        window.__micStarted = false;
        window.__micSilentShown = false;
        window.__srvNoticeShown = false;
        window.__micAnyWord = false;
        window.__micListeningSince = Date.now();
        bootRecognition();
    }

    // كروم يقطع جلسة الاستماع بعد صمت طويل ويرقّم النتائج من جديد،
    // فلو بقيت عدّادات الجلسة القديمة يتوقف الالتقاط بصمت والواجهة تقول «أنا أسمعك».
    // لذلك كل جلسة (حتى التي يعيد كروم تشغيلها) تبدأ بمحرّك جديد وعدّاد صفري.
    function bootRecognition() {
        if (!listening || activeMicIndex === null) return;

        // الخطة البديلة تعمل: لا نعيد تشغيل محرك المتصفح فوقها
        if (srvActive) return;

        interimConsumed = new Map();
        lastHeardAt = Date.now();
        clearTimeout(restartTimer);
        restartTimer = null;

        if (recognition) {
            try {
                recognition.onend = null;
                recognition.abort();
            } catch (error) {
                // تجاهل
            }
        }

        const engine = new SR();
        recognition = engine;
        // على أندرويد continuous=true كثيراً ما يفتح جلسة ما تلقط ولا كلمة،
        // فنجعلها جلسة واحدة ونعيد التشغيل من onend (وهذا موجود أصلاً).
        const isAndroid = /Android/i.test(navigator.userAgent);

        // لو تكررت جلسات فاضية نبدّل اللغة كبديل احتياطي
        engine.lang = window.__micLangAlt ? 'ar' : 'ar-SA';
        engine.continuous = !isAndroid;
        engine.interimResults = true;
        engine.maxAlternatives = 1;

        engine.onstart = () => {
            if (recognition !== engine) return;

            window.__micStarted = true;
            clearTimeout(window.__micStartWatch);
            interimConsumed = new Map();
            lastHeardAt = Date.now();
            restartFailures = 0;
            window.__micHeard = false;
        };

        engine.onresult = (event) => {
            if (recognition !== engine) return;

            lastHeardAt = Date.now();
            window.__micHeard = true;
            window.__micAnyWord = true;

            let interim = '';

            for (let i = event.resultIndex; i < event.results.length; i++) {
                const result = event.results[i];
                const transcript = result[0].transcript;
                const heardWords = normalizeArabic(transcript).split(' ').filter(Boolean);
                const already = interimConsumed.get(i) || 0;

                // المطابقة تجري على النتائج المؤقتة أيضاً لتظهر الكلمة لحظة نطقها
                if (listening && heardWords.length > already) {
                    const processed = consumeWords(heardWords.slice(already), result.isFinal);
                    interimConsumed.set(i, already + processed);
                }

                if (result.isFinal) {
                    interimConsumed.delete(i);
                } else {
                    interim += transcript + ' ';
                }
            }

            if (interim.trim() && listening) {
                const line = heardEl(activeMicIndex);
                if (line) line.textContent = 'سمعت: ' + interim.trim();
            }
        };

        engine.onerror = (event) => {
            if (recognition !== engine) return;
            if (event.error === 'aborted') return;

            // «لا كلام»: الجلسة فاضية — نوضّح السبب بدل صمت كامل
            if (event.error === 'no-speech') {
                window.__micNoSpeech = (window.__micNoSpeech || 0) + 1;

                const line = heardEl(activeMicIndex);
                if (line && window.__micNoSpeech === 3) {
                    line.textContent = 'المايك مفتوح بس ما وصلنا صوت — قرّب الجهاز، تكلم أعلى، وتأكد أن المايك مش مكتوم ولا محظور لكروم من إعدادات الجهاز.';
                }

                return;
            }

            if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                const line = heardEl(activeMicIndex);
                if (line) line.textContent = 'لم يُسمح بالوصول إلى الميكروفون — اسمح به من أيقونة القفل في المتصفح.';
                stopMic(false);
            } else if (event.error === 'network') {
                startServerMode();
            }
        };

        engine.onend = () => {
            if (recognition !== engine) return;

            recognition = null;

            if (!listening || activeMicIndex === null) return;

            // جلسة فاضية: نبدّل اللغة للمحاولة التالية بدل تكرار نفس الصمت
            if (!window.__micHeard) window.__micLangAlt = !window.__micLangAlt;

            scheduleRecognitionRestart();
        };

        try {
            engine.start();
            window.__micNoSpeech = 0;

            // إذا ما رجع «onstart» خلال ٥ ثوانٍ فالخدمة ما استجابت — نقول ذلك بدل الصمت
            clearTimeout(window.__micStartWatch);
            window.__micStartWatch = setTimeout(() => {
                if (recognition !== engine || window.__micStarted) return;

                const line = activeMicIndex !== null ? heardEl(activeMicIndex) : null;
                if (line) {
                    startServerMode();
                }
            }, 5000);

            // بدأ المحرك بس ما وصلت ولا كلمة: المشكلة في خدمة التعرّف بالمتصفح
            clearTimeout(window.__micSilentWatch);
            window.__micSilentWatch = setTimeout(() => {
                if (recognition !== engine || window.__micHeard || window.__micSilentShown) return;

                window.__micSilentShown = true;

                const line = activeMicIndex !== null ? heardEl(activeMicIndex) : null;
                if (line) {
                    startServerMode();
                }
            }, 8000);
        } catch (error) {
            // نُظهر سبب فشل البدء بدل إعادة محاولة صامتة
            const line = activeMicIndex !== null ? heardEl(activeMicIndex) : null;
            const code = error?.name || error?.message || 'خطأ';

            if (line) {
                line.textContent = `تعذر بدء المايك (${code}) — أعد المحاولة، أو اسمح بالمايك من أيقونة القفل.`;
            }

            if (!startServerMode()) {
                scheduleRecognitionRestart();
            }
        }
    }

    function scheduleRecognitionRestart() {
        if (!listening) return;

        restartFailures++;

        if (restartFailures > 8) {
            const index = activeMicIndex;
            stopMic(false);

            const line = index !== null ? heardEl(index) : null;
            if (line) {
                line.textContent = 'انقطع الاتصال بالميكروفون — اضغط زر المايك للبدء من جديد.';
            }

            return;
        }

        clearTimeout(restartTimer);
        restartTimer = setTimeout(bootRecognition, Math.min(1500, 250 * restartFailures));
    }

    // حماية: أحياناً تبقى جلسة الاستماع مفتوحة بدون أي نتيجة — نعيد تشغيلها بدل أن تعلّق.
    setInterval(() => {
        if (!listening || activeMicIndex === null) return;

        // مرّت ثوانٍ بلا كلمة واحدة منذ بدء الاستماع (حتى لو أعاد كروم تشغيل الجلسة):
        // نتحوّل إلى الخدمة البديلة بدل الدوران بلا نتيجة
        if (!window.__micAnyWord && Date.now() - (window.__micListeningSince || 0) > 9000) {
            startServerMode();
            return;
        }

        if (!recognition) return;

        if (Date.now() - lastHeardAt > 12000) {
            bootRecognition();
        }
    }, 4000);

    // ===== الخطة البديلة: تفريغ صوتي على السيرفر =====
    // بعض الأجهزة تفتح خدمة التعرّف داخل كروم المايك ولا ترجع كلمة واحدة (لا onaudiostart
    // ولا onresult). عندها نسجّل مقاطع قصيرة ونرسلها إلى رسوخ ليُفرَّغ، ونكمل بنفس منطق consumeWords.
    let srvStream = null;
    let srvActive = false;
    let srvPending = '';
    let srvTimer = null;
    let srvAudio = null;
    let srvAnalyser = null;
    let srvMeter = null;
    let srvPeak = 0;

    function serverSupported() {
        return !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder);
    }

    function stopServerMode() {
        srvActive = false;
        srvPending = '';
        clearTimeout(srvTimer);
        srvTimer = null;
        clearInterval(srvMeter);
        srvMeter = null;
        srvPeak = 0;

        if (srvAudio) {
            try { srvAudio.close(); } catch (error) {}
            srvAudio = null;
            srvAnalyser = null;
        }

        if (srvStream) {
            srvStream.getTracks().forEach(track => {
                try { track.stop(); } catch (error) {}
            });
            srvStream = null;
        }
    }

    async function startServerMode() {
        if (srvActive || !listening || activeMicIndex === null) return false;
        if (!serverSupported()) return false;

        srvActive = true;
        srvPending = '';

        // نوقف محرك المتصفح حتى لا يتنازع الاثنان على المايك
        if (recognition) {
            try {
                recognition.onend = null;
                recognition.abort();
            } catch (error) {}
            recognition = null;
        }

        clearTimeout(restartTimer);
        restartTimer = null;
        clearTimeout(window.__micStartWatch);
        clearTimeout(window.__micSilentWatch);

        const line = heardEl(activeMicIndex);

        if (line) {
            line.classList.remove('text-rosookh-leaf', 'text-rosookh-primary');
            line.classList.add('text-rosookh-textMuted');
            line.textContent = 'خدمة التعرّف في متصفحك ما رجعت كلمات — أسمعك الآن عبر خدمة رسوخ البديلة…';
        }

        try {
            srvStream = await navigator.mediaDevices.getUserMedia({ audio: true });

            // قياس مستوى الصوت: المقاطع الصامتة لا تُرسل (تفريغ الصمت يخترع كلمات)
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;

                if (AudioCtx) {
                    srvAudio = new AudioCtx();
                    srvAnalyser = srvAudio.createAnalyser();
                    srvAnalyser.fftSize = 1024;
                    srvAudio.createMediaStreamSource(srvStream).connect(srvAnalyser);

                    if (srvAudio.state === 'suspended' && srvAudio.resume) {
                        srvAudio.resume().catch(() => {});
                    }
                }
            } catch (error) {
                srvAudio = null;
                srvAnalyser = null;
            }
        } catch (error) {
            srvActive = false;
            srvStream = null;

            if (line) {
                line.textContent = 'لم نتمكن من فتح المايك — اسمح به من أيقونة القفل في المتصفح، أو جرّب متصفحاً آخر.';
            }

            return false;
        }

        serverLoop();

        return true;
    }

    function serverMime() {
        const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];

        for (const type of candidates) {
            if (window.MediaRecorder.isTypeSupported && window.MediaRecorder.isTypeSupported(type)) {
                return type;
            }
        }

        return '';
    }

    // مقطع مستقل كل مرة: بدء/إيقاف مسجّل جديد يعطي ملفاً كاملاً بترويسة صالحة
    function recordChunk(seconds) {
        return new Promise(resolve => {
            const parts = [];
            let recorder = null;
            let settled = false;
            srvPeak = 0;

            const buffer = srvAnalyser ? new Float32Array(srvAnalyser.fftSize) : null;

            clearInterval(srvMeter);
            srvMeter = srvAnalyser ? setInterval(() => {
                srvAnalyser.getFloatTimeDomainData(buffer);

                let peak = 0;

                for (let i = 0; i < buffer.length; i++) {
                    const value = Math.abs(buffer[i]);
                    if (value > peak) peak = value;
                }

                if (peak > srvPeak) srvPeak = peak;
            }, 100) : null;

            const finish = (blob) => {
                if (settled) return;
                settled = true;
                clearInterval(srvMeter);
                srvMeter = null;
                resolve(blob ? { blob, peak: srvPeak } : null);
            };

            try {
                const type = serverMime();
                recorder = type
                    ? new MediaRecorder(srvStream, { mimeType: type })
                    : new MediaRecorder(srvStream);
            } catch (error) {
                finish(null);
                return;
            }

            recorder.ondataavailable = (event) => {
                if (event.data && event.data.size) parts.push(event.data);
            };
            recorder.onstop = () => finish(new Blob(parts, { type: recorder.mimeType || 'audio/webm' }));

            try {
                recorder.start();
            } catch (error) {
                finish(null);
                return;
            }

            clearTimeout(srvTimer);
            srvTimer = setTimeout(() => {
                try { recorder.stop(); } catch (error) { finish(null); }
            }, seconds * 1000);
        });
    }

    function blobToBase64(blob) {
        return new Promise(resolve => {
            const reader = new FileReader();
            reader.onloadend = () => {
                const result = typeof reader.result === 'string' ? reader.result : '';
                const comma = result.indexOf(',');
                resolve(comma === -1 ? '' : result.slice(comma + 1));
            };
            reader.readAsDataURL(blob);
        });
    }

    async function serverLoop() {
        while (srvActive && listening && activeMicIndex !== null) {
            if (!srvStream || srvStream.getAudioTracks().every(track => track.readyState === 'ended')) {
                break;
            }

            const chunk = await recordChunk(3);

            if (!srvActive || !listening || activeMicIndex === null) break;
            if (!chunk || !chunk.blob || chunk.blob.size < 1500) continue; // صمت
            if (chunk.peak < 0.015) continue; // بلا صوت مسموع: لا نرسله

            const blob = chunk.blob;

            try {
                const audio = await blobToBase64(blob);

                if (!audio) continue;

                const response = await fetch(sttUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ audio, mime: blob.type || 'audio/webm' }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    serverFailure(response.status, data);
                    break;
                }

                const text = (data.text || '').trim();

                if (text && srvActive && listening) {
                    serverTranscript(text);
                }
            } catch (error) {
                // شبكة متقطعة: نكمل بالمقطع التالي بدل إيقاف التسميع
                continue;
            }
        }

        // آخر كلمة معلّقة من المقطع الأخير
        if (listening && activeMicIndex !== null && srvPending) {
            consumeWords([srvPending], true);
            srvPending = '';
        }
    }

    function serverTranscript(text) {
        const words = normalizeArabic((srvPending + ' ' + text).trim()).split(' ').filter(Boolean);

        if (!words.length) return;

        // نُبقي آخر كلمة معلّقة لأنها قد تكون نصف كلمة انقطع عند نهاية المقطع
        srvPending = words.pop();

        if (words.length) consumeWords(words, true);

        const line = activeMicIndex !== null ? heardEl(activeMicIndex) : null;

        if (line && !window.__srvNoticeShown) {
            window.__srvNoticeShown = true;
            line.textContent = 'التسميع يعمل الآن عبر خدمة رسوخ — اتلُ الآية بصوت واضح وأكمل.';
            line.classList.remove('text-rosookh-primary');
            line.classList.add('text-rosookh-textMuted');
        }
    }

    function serverFailure(status, data) {
        const line = activeMicIndex !== null ? heardEl(activeMicIndex) : null;
        const code = data && data.code ? data.code : '';

        if (status === 503 || code === 'not_configured') {
            if (line) {
                line.textContent = 'خدمة التعرّف في متصفحك ما تعمل، والخدمة البديلة غير مُفعّلة على السيرفر بعد. جرّب متصفحاً أو جوالاً آخر مؤقتاً.';
            }
        } else if (status === 429 || code === 'rate_limited') {
            if (line) {
                line.textContent = 'الخدمة البديلة مشغولة الآن — انتظر قليلاً ثم اضغط المايك مرة أخرى.';
            }
        } else {
            if (line) {
                line.textContent = 'تعذّر تفريغ الصوت من الخدمة البديلة — اضغط المايك للمحاولة من جديد.';
            }
        }

        stopMic(false);
    }

    function stopMic(resetLine = true) {
        stopServerMode();
        listening = false;
        clearTimeout(restartTimer);
        restartTimer = null;

        if (recognition) {
            try {
                recognition.onend = null;
                recognition.stop();
                recognition.abort();
            } catch (error) {
                // تجاهل
            }
            recognition = null;
        }

        if (activeMicIndex !== null) {
            const list = slideWords[activeMicIndex] || [];

            // عند الإيقاف يرجع النص ظاهراً كاملاً حتى لا يبقى مضبباً
            list.forEach(word => word.span.classList.remove('is-hidden'));

            setMicButtonState(activeMicIndex, false);

            if (resetLine) {
                const line = heardEl(activeMicIndex);
                if (line && pointer > 0) {
                    line.textContent = 'توقفنا — ما قلته بقي ظاهراً، اضغط المايك للمتابعة.';
                    line.classList.remove('text-rosookh-leaf', 'text-rosookh-primary');
                    line.classList.add('text-rosookh-textMuted');
                }
            }

            activeMicIndex = null;
        }
    }

    loadSaved();
    applySavedReveals();
    syncFromServer();

    document.querySelectorAll('.recite-mic-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const index = parseInt(btn.dataset.ayahIndex);

            if (listening && activeMicIndex === index) {
                stopMic();
                return;
            }

            startMic(index);
        });
    });

    // Save session
    document.getElementById('save-session').addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;

        const sessionId = await startReciteSession();

        if (!sessionId) {
            button.disabled = false;
            alert('تعذر بدء جلسة التسميع. حدّث الصفحة وحاول مرة أخرى.');
            return;
        }

        const payload = {
            session_id: sessionId,
            ratings: Object.entries(ratings).map(([index, rating]) => ({
                ayah_id: parseInt(slides[index].dataset.ayahId),
                rating: rating,
                revealed: slides[index].querySelector('[data-revealed]')?.dataset.revealed === 'true'
            }))
        };

        try {
            const response = await fetch('/api/recite/complete', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify(payload)
            });

            if (response.ok) {
                window.location.href = '{{ route('adult.dashboard') }}';
            } else {
                button.disabled = false;
                alert('تعذر حفظ الجلسة، حاول مرة أخرى.');
                console.error('Save failed:', response.status, await response.text());
            }
        } catch (err) {
            button.disabled = false;
            console.error('Save error:', err);
        }
    });

    // الرجوع من الملخص إلى الآيات لتعديل التقييم
    document.getElementById('back-to-ayahs')?.addEventListener('click', () => {
        completeDiv.classList.add('hidden');
        document.getElementById('recite-container')?.classList.remove('hidden');
        updateProgress();
    });

    function toArabicDigits(value) {
        return String(value).replace(/\d/g, (digit) => '٠١٢٣٤٥٦٧٨٩'[digit]);
    }

    function showComplete() {
        stopMic(false);

        const perfect = Object.values(ratings).filter(r => r === 'perfect').length;
        const good = Object.values(ratings).filter(r => r === 'good').length;
        const needsWork = Object.values(ratings).filter(r => r === 'needs_work').length;
        const rated = perfect + good + needsWork;

        document.getElementById('perfect-count').textContent = perfect;
        document.getElementById('good-count').textContent = good;
        document.getElementById('needs-work-count').textContent = needsWork;

        // رسالة حسب نتيجة التسميع
        const messageEl = document.getElementById('completion-message');
        const reviewEl = document.getElementById('completion-review');

        if (rated === 0) {
            messageEl.textContent = 'أنهيت الآيات، بس ما قيّمت ولا آية — ارجع بالزر «السابقة» وقيّم أداءك حتى نحسب خطة اليوم صح.';
        } else if (rated < totalSlides) {
            messageEl.textContent = `سمّعت ${toArabicDigits(rated)} من ${toArabicDigits(totalSlides)} آية اليوم — كمّل تقييم الباقي حتى تكون خطتك دقيقة.`;
        } else if (needsWork === 0) {
            messageEl.textContent = 'ما شاء الله! أتممت خطة اليوم كلها بتسميع متقن 🌱';
        } else if (needsWork <= Math.floor(totalSlides / 2)) {
            messageEl.textContent = 'ما شاء الله! أتممت خطة اليوم — أداء جيد، وبعض الآيات تحتاج تثبيت.';
        } else {
            messageEl.textContent = 'أتممت خطة اليوم — لا بأس، التكرار هو الطريق. الآيات الصعبة محفوظة لك للمراجعة.';
        }

        const weakNumbers = Object.entries(ratings)
            .filter(([, rating]) => rating === 'needs_work')
            .map(([index]) => slides[index]?.dataset.ayahNumber)
            .filter(Boolean);

        if (weakNumbers.length) {
            reviewEl.textContent = `ستُضاف لقائمة المراجعة: الآية ${weakNumbers.map(n => toArabicDigits(Number(n))).join('، ')}.`;
            reviewEl.classList.remove('hidden');
        } else {
            reviewEl.classList.add('hidden');
        }

        document.getElementById('recite-container')?.classList.add('hidden');
        completeDiv.classList.remove('hidden');

        progressBar.style.width = '100%';
        progressText.textContent = `${toArabicDigits(totalSlides)} من ${toArabicDigits(totalSlides)}`;

        try {
            completeDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (error) {
            // تجاهل
        }
    }

    // Initial
    updateProgress();
});
</script>
@endpush

</x-layouts.adult>
