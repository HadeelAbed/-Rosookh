// تسميع دقيق على الجهاز (Tilawa) — Pilot
// يشتغل على صفحة التسميع فقط: يتابع القارئ آية بكلمة، ويعلّم الكلمات الناقصة أو المختلفة.
// المحرك يُحمَّل عند الضغط فقط حتى لا يثقل الصفحة.

const root = document.getElementById('tilawa-pilot');

if (root) {
    const libraryMode = root.dataset.mode === 'library';
    const startBtn = root.querySelector('[data-tilawa-start]');
    const stopBtn = root.querySelector('[data-tilawa-stop]');
    const statusEl = root.querySelector('[data-tilawa-status]');
    const progressWrap = root.querySelector('[data-tilawa-progress]');
    const barEl = root.querySelector('[data-tilawa-bar]');
    const liveWrap = root.querySelector('[data-tilawa-live]');
    const liveText = root.querySelector('[data-tilawa-live-text]');
    const levelWrap = root.querySelector('[data-tilawa-level-wrap]');
    const levelBar = root.querySelector('[data-tilawa-level]');
    const micTestBtn = root.querySelector('[data-tilawa-mic-test]');

    const slides = Array.from(document.querySelectorAll(libraryMode ? '.ayah-item' : '.recite-ayah'));
    const ayahNumbers = slides.map((slide) => Number(slide.dataset.ayahNumber));

    const MISTAKE_LABELS = {
        wrong_word: 'كلمة مختلفة',
        omitted_word: 'كلمة ناقصة',
        added_word: 'كلمة زايدة',
        skipped_passage: 'مقطع متخطّى',
    };

    const state = {
        sdk: null,
        tilawa: null,
        session: null,
        mic: null,
        fallback: null,
        runToken: 0,
        running: false,
        currentSlide: -1,
        mistakes: {},
    };
    let libraryStartPromise = null;

    function say(text) {
        statusEl.textContent = text;
    }

    // مؤشر حي: مستوى صوت المايك + متابعة آخر حدث، حتى يكون واضح هل بنلقط صوت ولا لا.
    const live = { raf: null, wired: [], watchdog: null, lastLoud: 0, lastEvent: 0, done: false };

    function levelOf(analyser, samples) {
        analyser.getFloatTimeDomainData(samples);

        let sum = 0;
        for (let i = 0; i < samples.length; i++) sum += samples[i] * samples[i];

        return Math.min(100, Math.round(Math.sqrt(sum / samples.length) * 500));
    }

    // مؤشر المستوى يجي من المحرك نفسه (onLevel بـdBFS) — يشتغل على الجوال بلا AnalyserNode
    function showLevel(db) {
        levelWrap.classList.remove('hidden');

        const pct = Math.max(0, Math.min(100, Math.round((Number(db) + 60) * 2)));
        levelBar.style.width = pct + '%';

        if (pct >= 8) live.lastLoud = Date.now();
    }

    function startLive() {
        liveWrap.classList.remove('hidden');
        liveWrap.classList.add('flex');
        levelBar.style.width = '0%';
        live.lastEvent = Date.now();
        live.lastLoud = 0;
        live.done = false;
        liveText.textContent = 'أنا أسمعك… اقرأ بصوت واضح.';

        live.watchdog = window.setInterval(() => {
            if (!state.running || live.done) return;

            const now = Date.now();

            // بدون مؤشر صوت: نعتمد على أحداث المحرك حتى ما نطفي القارئ اللي عم يتلا
            if (!live.lastLoud) {
                liveText.textContent = now - live.lastEvent > 9000
                    ? 'ما وصلنا أي صوت من المايك — تأكد أنه مفتوح ومش مكتوم.'
                    : 'أنا أسمعك… كمّل التلاوة.';

                return;
            }

            if (now - live.lastLoud > 6000) {
                liveText.textContent = 'الصوت واصل، بس في سكوت ' + Math.round((now - live.lastLoud) / 1000) + ' ثوان — اقرأ بصوت أوضح.';
            } else if (now - live.lastEvent > 12000) {
                liveText.textContent = 'أسمع صوتك، بس المحرك لسا ما تعرّف على كلمة — اقرأ أوضح وبتمهّل.';
            } else {
                liveText.textContent = 'أنا أسمعك… كمّل التلاوة.';
            }
        }, 2000);
    }

    function stopLive() {
        window.clearInterval(live.watchdog);
        live.watchdog = null;
        window.cancelAnimationFrame(live.raf);
        live.raf = null;

        live.wired.forEach((node) => {
            try {
                node.disconnect();
            } catch (error) {
                // العقدة ممكن تكون مفصولة أصلاً
            }
        });

        live.wired = [];
        levelBar.style.width = '0%';
        levelWrap.classList.add('hidden');
        liveWrap.classList.add('hidden');
        liveWrap.classList.remove('flex');
    }

    // تجربة سريعة بدون تحميل المحرك: 5 ثوان تثبت إذا المايك يلقط صوت ولا لا.
    async function testMicrophone() {
        if (state.running) return;

        micTestBtn.disabled = true;
        say('نختبر الميكروفون… اتكلم بصوت عادي 5 ثوان.');

        let stream = null;
        let context = null;

        // لو ما رد المتصفح على طلب الان، نرجّع الزر ونوضّح بدل ما يضل معلّق
        const request = navigator.mediaDevices.getUserMedia({ audio: true });
        const timeout = new Promise((resolve, reject) => {
            window.setTimeout(() => {
                const error = new Error('لم يصل رد من المتصفح بخصوص إذن الميكروفون.');
                error.name = 'MicrophoneError';
                error.reason = 'timeout';
                reject(error);
            }, 20000);
        });

        try {
            stream = await Promise.race([request, timeout]);
            context = new (window.AudioContext || window.webkitAudioContext)();
            await context.resume?.();
        } catch (error) {
            // لو وصل الستريم بعد المهلة، نسكّر التراكات حتى ما يبقى المايك مفتوح
            request.then((late) => late.getTracks().forEach((track) => track.stop())).catch(() => {});
            micTestBtn.disabled = false;
            await microphoneFailed(error);

            return;
        }

        const analyser = context.createAnalyser();
        analyser.fftSize = 1024;

        const source = context.createMediaStreamSource(stream);
        source.connect(analyser);

        const samples = new Float32Array(analyser.fftSize);
        const startedAt = Date.now();
        let peak = 0;
        let raf = null;

        levelWrap.classList.remove('hidden');

        const tick = () => {
            const pct = levelOf(analyser, samples);
            peak = Math.max(peak, pct);
            levelBar.style.width = pct + '%';

            if (Date.now() - startedAt < 5000) {
                raf = window.requestAnimationFrame(tick);
            }
        };

        tick();

        window.setTimeout(async () => {
            window.cancelAnimationFrame(raf);

            try {
                source.disconnect();
                analyser.disconnect();
            } catch (error) {
                // تم الفصل
            }

            stream.getTracks().forEach((track) => track.stop());
            await context.close?.();

            levelBar.style.width = '0%';
            levelWrap.classList.add('hidden');
            micTestBtn.disabled = false;

            say(peak >= 10
                ? 'الميكروفون شغال ✓ سمعنا صوتك (مستوى ' + peak + '%). اضغط «ابدأ التسميع».'
                : 'الميكروفون مفتوح بس ما وصلنا صوت — تأكد من اختيار المايك الصحيح أو قرّب منه.');
        }, 5100);
    }

    micTestBtn?.addEventListener('click', testMicrophone);

    // عند الفشل نعرض تفاصيل قابلة للنسخ حتى نعرف السبب الحقيقي بدل تخمينه.
    function showDiagnostics(text) {
        const box = root.querySelector('[data-tilawa-detail]');
        const copy = root.querySelector('[data-tilawa-copy]');

        if (box) {
            box.textContent = text;
            box.classList.remove('hidden');
        }

        if (copy) {
            copy.classList.remove('hidden');
            copy.onclick = async () => {
                try {
                    await navigator.clipboard.writeText(text);
                    copy.textContent = 'تم النسخ ✓';
                } catch (error) {
                    copy.textContent = 'حدّد النص وانسخه يدوياً';
                }
            };
        }
    }

    // فحص بديهي قبل تنزيل المحرك: نوضّح للمستخدم ليش ما رح يشتغل بدل رسالة مبهمة.
    function environmentIssue() {
        const ua = navigator.userAgent || '';

        // متصفحات التطبيقات (واتساب/فيسبوك/إنستغرام…) ما تسمح بالمايك أصلاً
        if (/FBAN|FBAV|FBIOS|Instagram|Line\/|WhatsApp|Twitter|Snapchat|MicroMessenger|;\s*wv\)/i.test(ua)) {
            return 'افتح رُسوخ من متصفح الجوال نفسه (Safari أو Chrome) — المتصفح اللي جوات واتساب/فيسبوك ما يسمح بالمايك.';
        }

        if (!window.isSecureContext) {
            return 'لازم تفتح الصفحة عبر https أو localhost حتى يسمح المتصفح بالميكروفون.';
        }

        // التسميع يشتغل بتعرّف الصوت المدمج في المتصفح — ما نطلب منه WebAssembly الثقيل
        if (!(window.SpeechRecognition || window.webkitSpeechRecognition)) {
            return 'هذا المتصفح ما يدعم التعرّف الصوتي — افتح رُسوخ في كروم أو سفاري محدّث.';
        }

        return null;
    }

    function wordsOf(index) {
        return Array.from(slides[index]?.querySelectorAll(libraryMode ? '.ayah-word' : '.recite-word') || []);
    }

    function revealSlide(index) {
        const slide = slides[index];
        if (!slide) return;

        if (libraryMode) return;

        const box = slide.querySelector('[data-revealed]');
        if (box) {
            box.dataset.revealed = 'true';
            box.classList.remove('bg-rosookh-secondary/30', 'hover:bg-rosookh-secondary/50');
        }
        box?.querySelector('.hidden-text-overlay')?.classList.add('hidden');
        slide.querySelector('.actual-text')?.classList.remove('hidden');
    }

    function showSlide(index) {
        if (index === state.currentSlide) return;

        if (!libraryMode) {
            slides.forEach((slide, i) => slide.classList.toggle('hidden', i !== index));
        }
        state.currentSlide = index;
        if (!libraryMode) revealSlide(index);
        slides[index]?.scrollIntoView({ behavior: 'smooth', block: 'center' });

        const bar = document.getElementById('progress-bar');
        const text = document.getElementById('progress-text');
        if (bar) bar.style.width = (((index + 1) / slides.length) * 100) + '%';
        if (text) text.textContent = `${index + 1} من ${slides.length}`;
    }

    function markWordsUpTo(index, wordNumber) {
        const list = wordsOf(index);
        const upto = Math.min(Number(wordNumber) || 0, list.length);

        for (let i = 0; i < upto; i++) {
            const span = list[i];
            if (span.classList.contains(libraryMode ? 'is-tasmee-bad' : 'is-bad')) continue;
            span.classList.remove('is-hidden');
            span.classList.add(libraryMode ? 'is-tasmee-ok' : 'is-ok');
        }
    }

    function markMistake(index, wordNumber) {
        const list = wordsOf(index);
        const span = list[Math.max(0, (Number(wordNumber) || 1) - 1)];
        if (!span) return;

        span.classList.remove('is-hidden', libraryMode ? 'is-tasmee-ok' : 'is-ok');
        span.classList.add(libraryMode ? 'is-tasmee-bad' : 'is-bad');

        // بعد التنبيه ترجع الكلمة مخفية (غير مقروءة) حتى يعيدها القارئ
        window.setTimeout(() => {
            span.classList.remove(libraryMode ? 'is-tasmee-bad' : 'is-bad');
            span.classList.add(libraryMode ? 'is-tasmee-hidden' : 'is-hidden');
        }, 1800);
    }

    function rateSlide(index) {
        if (libraryMode) return;
        const mistakes = state.mistakes[index] || 0;
        const rating = mistakes === 0 ? 'perfect' : mistakes <= 2 ? 'good' : 'needs_work';

        slides[index]?.querySelector(`.recite-rating-btn[data-rating="${rating}"]`)?.click();
    }

    function handlePosition(expected) {
        if (!expected) return;

        live.lastEvent = Date.now();

        const index = ayahNumbers.indexOf(Number(expected.ayah));
        if (index === -1) return;

        // ما خلّصه القارئ من آيات يتقيّم تلقائياً حسب عدد التنبيهات
        if (state.currentSlide !== -1 && index > state.currentSlide) {
            for (let i = state.currentSlide; i < index; i++) rateSlide(i);
        }

        showSlide(index);
        markWordsUpTo(index, expected.word);

        const wordsInAyah = wordsOf(index).length;
        if (index === slides.length - 1 && Number(expected.word) >= wordsInAyah) {
            live.done = true;
            liveText.textContent = 'سمعناك ✓ — الآية كاملة.';
            say('سمعناك ✓ — اضغط «أنهيت التسميع».');
        }
    }

    function handleChecker(event) {
        const ayah = Number(event.location?.ayah);
        const index = ayahNumbers.indexOf(ayah);
        if (index === -1) return;

        state.mistakes[index] = (state.mistakes[index] || 0) + 1;
        markMistake(index, event.location?.word);

        const label = MISTAKE_LABELS[event.errorClass] || 'كلمة تحتاج مراجعة';
        say(`تنبيه: ${label} في الآية ${ayah} — كمّل ولا توقف.`);
    }

    function handleEvent(event) {
        if (event.type === 'position') {
            handlePosition(event.expected || event.observed?.[0]?.word);
        } else if (event.type === 'checker' && event.state === 'confirmed') {
            handleChecker(event);
        }
    }

    async function microphoneDenied() {
        try {
            const status = await navigator.permissions.query({ name: 'microphone' });

            return status.state === 'denied';
        } catch (error) {
            return false;
        }
    }

    async function microphoneFailed(error) {
        window.__tilawaPilotError = error;
        console.error('[tilawa-pilot] microphone failed', error);

        // نوقف أولاً حتى لا تستبدل رسالة الإيقاف سبب الفشل
        await stop(false);

        const reason = error?.reason || '';
        const message = reason === 'denied'
            ? 'الميكروفون محظور لهذا الموقع. اضغط أيقونة الميكروفون/القفل بجانب العنوان، اختر «السماح»، ثم أعد المحاولة.'
            : reason === 'insecure-context'
                ? 'الميكروفون يحتاج فتح الصفحة عبر https أو localhost.'
                : reason === 'timeout'
                    ? 'المتصفح لسا ينتظر إذن الميكروفون — اضغط «السماح» في النافذة اللي فوق، أو من أيقونة القفل بجانب العنوان، وبعدين جرّب من جديد.'
                    : 'ما قدرنا نفتح الميكروفون (' + (reason || error?.message || 'سبب غير معروف') + '). تأكد أنه موصول ومش مستخدم بتطبيق ثاني.';

        showDiagnostics([
            'stage: microphone',
            'name: ' + (error?.name || '-'),
            'reason: ' + (reason || '-'),
            'message: ' + (error?.message || '-'),
        ].join('\n'));

        say(message);
    }

    function lockLegacyMic(locked) {
        document.querySelectorAll(libraryMode ? '.ayah-mic-btn, #inline-mic, #tasmee-mic' : '.recite-mic-btn').forEach((btn) => {
            btn.disabled = locked;
            btn.classList.toggle('opacity-40', locked);
        });
    }

    // ملف المرجع محجوب على الاستضافة بصيغة .json، فننزّله بصيغة .dat ونمرّره للمحرك جاهزاً
    async function loadReference(assetBase) {
        const url = (assetBase || '/tilawa/v2/') + 'reference/ref-v3.dat';

        const read = async (response) => {
            try {
                return await response.json();
            } catch (error) {
                return null;
            }
        };

        try {
            if ('caches' in window) {
                const cache = await caches.open('tilawa-reference-v1');
                let response = await cache.match(url);

                if (!response) {
                    response = await fetch(url);
                    if (!response.ok) return null;
                    cache.put(url, response.clone()).catch(() => {});
                }

                return await read(response);
            }

            const response = await fetch(url);

            return response.ok ? await read(response) : null;
        } catch (error) {
            console.warn('[tilawa-pilot] reference unavailable', error);

            return null;
        }
    }

    // ===== تسميع سريع احتياطي: تعرّف المتصفح نفسه إذا فشل/تأخر تحميل المحرّك =====
    function normalizeWord(text) {
        return (text || '')
            .replace(/[\u064B-\u0652\u0670\u06D6-\u06ED\u0640]/g, '')
            .replace(/[\u0623\u0625\u0622\u0671]/g, '\u0627')
            .replace(/\u0649/g, '\u064A')
            .replace(/\u0629/g, '\u0647')
            .replace(/\u06CC/g, '\u064A')
            .replace(/\u06A9/g, '\u0643')
            .replace(/[^\u0621-\u064A\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    // التسميع يبدأ دائماً بمحرّك التعرّف المدمج في المتصفح: يلتقط الكلمات أولاً بأول
    // وبلا أي تنزيل. المحرك الدقيق (~50 ميجا) كان يعلّق الجوال قبل أول كلمة.
    function preferFastEngine() {
        return true;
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

    // تعرّف المتصفح يكتب الكلمة بصيغة قريبة لا مطابقة (حركات، مدّ، همزات):
    // نقبل التشابه القريب، وإلا ما تُحسب ولا كلمة صحيحة.
    function wordsMatch(heard, expected) {
        if (!heard || !expected) return false;
        if (heard === expected) return true;
        if (expected.length < 3) return false;

        const allowed = expected.length >= 6 ? 2 : 1;

        if (levenshtein(heard, expected) <= allowed) return true;

        // تكتب بلا حروف المدّ: «مالك» ↔ «ملك»، «سليمان» ↔ «سليمن»
        if (expected.length >= 4) {
            const strip = (w) => w.replace(/[اوي]/g, '');
            const a = strip(heard);
            const b = strip(expected);

            if (a && a === b) return true;
            if (a.length >= 4 && b.length >= 4 && levenshtein(a, b) <= 1) return true;
        }

        return false;
    }

    function startFallback(fast = false) {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

        if (!SpeechRecognition) return false;

        const slide = Math.max(state.currentSlide, 0);
        const pointer = { slide, word: 0 };

        const finishSlide = () => {
            live.done = true;
            liveText.textContent = 'سمعناك ✓ — الآية كاملة.';
            if (!libraryMode) rateSlide(pointer.slide);
            say('سمعناك ✓ — اضغط «أنهيت التسميع».');

            // في المهام متعددة الآيات ننتقل للآية التالية تلقائياً
            if (pointer.slide < slides.length - 1) {
                window.setTimeout(() => {
                    pointer.slide += 1;
                    pointer.word = 0;
                    showSlide(pointer.slide);
                    live.done = false;
                    liveText.textContent = 'كمّل الآية التالية…';
                }, 1500);
            }
        };

        let gotWords = false;
        let lastAcceptedAt = Date.now();
        let lastMistakeAt = 0;
        let fastTimer = null;
        let reminderTimer = null;

        const acceptToken = (raw) => {
            const clean = normalizeWord(raw);
            if (!clean) return;

            const list = wordsOf(pointer.slide);
            const words = list.map((span) => normalizeWord(span.textContent));

            for (let look = 0; look < 5; look++) {
                const index = pointer.word + look;
                // نهاية الآية: نكمل لتنبيه الكلمة الخطأ بدل الخروج بصمت
                if (index >= words.length) break;

                if (wordsMatch(clean, words[index])) {
                    pointer.word = index + 1;
                    live.lastEvent = Date.now();
                    lastAcceptedAt = Date.now();
                    gotWords = true;
                    markWordsUpTo(pointer.slide, pointer.word);

                    if (pointer.word >= words.length) finishSlide();

                    return;
                }
            }

            // كلمة مفهومة لكنها ليست التالية: تنبيه خطأ واضح + تعليم الكلمة الحمراء
            if (clean.length >= 2 && Date.now() - lastMistakeAt > 2500) {
                lastMistakeAt = Date.now();
                const expected = list[pointer.word]?.textContent?.trim() || '';
                markMistake(pointer.slide, pointer.word + 1);

                say(expected
                    ? `سمعنا «${clean}» — الكلمة المطلوبة «${expected}» ؛ أعدها ثم كمّل.`
                    : 'سمعنا كلمة غير متوقعة — أعد الكلمة المظللة.');
            }
        };

        // النتائج المؤقتة تصل أثناء الكلام — نلتقط منها الكلمة التالية فوراً حتى لا
        // تبدو المتابعة متأخرة. نكتفي بأقرب كلمتين حتى لا نقفز بتخمين بعيد.
        const acceptInterim = (raw) => {
            const clean = normalizeWord(raw);
            if (!clean) return;

            const list = wordsOf(pointer.slide);
            const words = list.map((span) => normalizeWord(span.textContent));

            for (let look = 0; look < 2; look++) {
                const index = pointer.word + look;
                if (index >= words.length) return;

                if (wordsMatch(clean, words[index])) {
                    pointer.word = index + 1;
                    live.lastEvent = Date.now();
                    lastAcceptedAt = Date.now();
                    gotWords = true;
                    markWordsUpTo(pointer.slide, pointer.word);

                    if (pointer.word >= words.length) finishSlide();

                    return;
                }
            }
        };

        const recognition = new SpeechRecognition();
        recognition.lang = 'ar-SA';
        recognition.continuous = true;
        recognition.interimResults = true;
        recognition.maxAlternatives = 1;

        recognition.onresult = (event) => {
            let interim = '';

            for (let i = event.resultIndex; i < event.results.length; i++) {
                const result = event.results[i];
                const text = result[0]?.transcript || '';

                if (result.isFinal) {
                    text.split(/\s+/).forEach(acceptToken);
                } else {
                    interim += ' ' + text;
                    text.split(/\s+/).forEach(acceptInterim);
                }
            }

            if (interim.trim() && !live.done) {
                liveText.textContent = 'سمعناك: ' + interim.trim();
            }
        };

        let networkErrors = 0;

        recognition.onerror = (event) => {
            const reason = event.error || '';

            if (reason === 'not-allowed' || reason === 'service-not-allowed' || reason === 'audio-capture') {
                say('الميكروفون محظور أو مشغول. اضغط أيقونة الميكروفون بجانب العنوان، اختر «السماح»، وسكّر أي تطبيق يستخدم المايك.');
                stop(false);

                return;
            }

            // تعرّف المتصفح يحتاج إنترنت؛ إذا تكرر الخطأ نوقف بدل ما يظل يعيد المحاولة بصمت
            if (reason === 'network') {
                networkErrors += 1;

                // تعرّف المتصفح يحتاج إنترنت — ما نبدّل لمحرّك ينزّل ٥٠ ميجا
                if (networkErrors >= 2) {
                    say('خدمة التعرّف الصوتي ما وصلها إنترنت — تأكد من الاتصال، أو افتح الموقع في كروم محدّث.');
                }
            }
        };

        recognition.onend = () => {
            if (!state.running || state.fallback !== recognition) return;

            try {
                recognition.start();
            } catch (error) {
                // تجاهل
            }
        };

        try {
            recognition.start();
        } catch (error) {
            return false;
        }

        // التعرّف السريع يعتمد على خدمة المتصفح: إذا ما التقط شيئاً ننتقل للمحرك الدقيق
        const goPrecise = (reason) => {
            if (state.fallback !== recognition) return;

            say(reason);
            state.fallback = null;
            state.running = false;
            window.clearTimeout(fastTimer);
            window.clearInterval(reminderTimer);

            try {
                recognition.onend = null;
                recognition.onerror = null;
                recognition.stop();
            } catch (error) {
                // تجاهل
            }

            stopBtn.classList.add('hidden');
            startBtn.classList.remove('hidden');
            state.runToken += 1;
            startPrecise(state.runToken);
        };

        if (state.currentSlide === -1) showSlide(slide);

        state.fallback = recognition;
        state.running = true;
        window.tilawaPilotStop = () => stop(false);

        startBtn.classList.add('hidden');
        stopBtn.classList.remove('hidden');
        lockLegacyMic(true);
        startLive();
        levelWrap.classList.add('hidden');
        say(fast
            ? 'بدأ التسميع… اتلُ بصوت واضح.'
            : 'المحرك الدقيق ما تحمّل على هذا الجهاز — شغّلنا التسميع السريع، اتلُ بصوت واضح.');

        // بلا تنزيل ولا تبديل محرك: لو ما وصلت كلمة نوضّح للمستخدم بدل ما ينتظر بلا نهاية
        fastTimer = window.setTimeout(() => {
            if (gotWords || state.fallback !== recognition) return;

            say('ما وصلنا أي كلمة من المايك — تأكد أن الميكروفون مسموح، وقرّب الجهاز، ثم اقرأ بصوت أوضح.');
        }, 12000);
        state.fastTimer = fastTimer;

        // تذكير بالكلمة التالية إذا مرّ وقت بلا تقدّم
        reminderTimer = window.setInterval(() => {
            if (state.fallback !== recognition || live.done) return;

            if (Date.now() - lastAcceptedAt < 9000) return;

            const next = wordsOf(pointer.slide)[pointer.word]?.textContent?.trim();

            if (!next) return;

            lastAcceptedAt = Date.now();
            say(`تذكير: الكلمة التالية «${next}» — اقرأها ثم كمّل.`);
        }, 4000);
        state.reminderTimer = reminderTimer;

        return true;
    }

    async function start() {
        if (state.running) return;

        // كل ضغطة بدء لها رقم؛ لو المستخدم ضغط إيقاف أثناء التحميل نلغي البدء القديم
        const token = ++state.runToken;

        const issue = environmentIssue();
        if (issue) {
            say(issue);

            return;
        }

        if (await microphoneDenied()) {
            say('الميكروفون محظور لهذا الموقع. اضغط أيقونة الميكروفون بجانب العنوان، اختر «السماح»، ثم أعد المحاولة.');

            return;
        }

        // على الجوال نبدأ بالتعرّف المدمج فوراً: المحرك الدقيق يتطلب تنزيلاً طويلاً
        // (موديل + runtime + مرجع) فيجعل زر المايك يبدو معطلاً لدقائق.
        if (preferFastEngine()) {
            startBtn.disabled = true;

            try {
                if (navigator.mediaDevices?.getUserMedia) {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    stream.getTracks().forEach((track) => track.stop());
                }
            } catch (error) {
                startBtn.disabled = false;
                await microphoneFailed(error);

                return;
            }

            startBtn.disabled = false;

            if (state.runToken !== token) return;

            if (startFallback(true)) return;
        }

        await startPrecise(token);
    }

    async function startPrecise(token) {
        startBtn.disabled = true;
        progressWrap.classList.remove('hidden');
        barEl.style.width = '0%';
        say('نجهّز محرك التسميع على الجهاز…');

        // نحجز الميكروفون ضمن نفس الضغطة قبل تنزيل المحرك (iOS Safari يحتاج ذلك).
        let prepared = null;
        try {
            if (!state.sdk) state.sdk = await import('@tilawa/core/web');
            prepared = state.sdk.prepareMicrophone?.() || null;
        } catch (error) {
            progressWrap.classList.add('hidden');
            await microphoneFailed(error);

            return;
        }

        // نحتفظ بالستريم والسياق لنعرض مستوى الصوت أثناء الاستماع.
        let preparedStream = null;

        // ننتظر إذن الميكروفون فعلياً قبل تنزيل المحرك (وبحد أقصى 20 ثانية)
        if (prepared) {
            try {
                preparedStream = await Promise.race([
                    prepared.stream,
                    new Promise((resolve, reject) => {
                        window.setTimeout(() => {
                            const error = new Error('لم يصل رد من المتصفح بخصوص إذن الميكروفون.');
                            error.name = 'MicrophoneError';
                            error.reason = 'timeout';
                            reject(error);
                        }, 20000);
                    }),
                ]);
            } catch (error) {
                prepared.release?.();
                progressWrap.classList.add('hidden');
                startBtn.disabled = false;
                await microphoneFailed(error);

                return;
            }
        }

        let loadError = null;

        // جرّب الطبقة المطلوبة، وإذا فشلت جرّب النسخة المصغّرة (25MB) — أحياناً حجم 68MB هو المشكلة.
        const requestedTier = root.dataset.tier || 'auto';
        const assetBase = root.dataset.assetBase || '/tilawa/v2/';
        const tiers = requestedTier === 'lite' ? ['lite'] : [requestedTier, 'lite'];
        const reference = await loadReference(assetBase);

        for (const tier of tiers) {
            for (let attempt = 1; attempt <= 2; attempt++) {
                try {
                    if (!state.sdk) state.sdk = await import('@tilawa/core/web');

                    // مهلة 60 ثانية: نلغي التحميل فعلياً حتى ما يظل يستهلك نت وذاكرة فوق التسميع السريع
                    const controller = new AbortController();
                    const abortTimer = window.setTimeout(() => controller.abort(), 60000);

                    try {
                        state.tilawa = await state.sdk.createTilawa({
                            tier,
                            assetBase,
                            reference: reference || undefined,
                            signal: controller.signal,
                            onProgress: (progress) => {
                                const pct = Math.round((progress.fraction || 0) * 100);
                                barEl.style.width = pct + '%';
                                say(`نجهّز السماع… ${pct}%`);
                            },
                        });
                    } finally {
                        window.clearTimeout(abortTimer);
                    }

                    loadError = null;
                    break;
                } catch (error) {
                    loadError = error;
                    console.error(`[tilawa-pilot] load failed (tier ${tier}, attempt ${attempt})`, error);

                    if (attempt === 1) {
                        await new Promise((resolve) => window.setTimeout(resolve, 1200));
                    }
                }
            }

            if (!loadError) break;
        }

        if (loadError) {
            prepared?.release?.();
            progressWrap.classList.add('hidden');
            startBtn.disabled = false;

            // لو المستخدم أوقف أثناء التحميل، ما نبدأ التسميع السريع
            if (state.runToken !== token) return;

            // المحرك الدقيق ما حضر — نكمل بتعرّف المتصفح حتى ما يضيع تسميع الطفل
            if (startFallback()) {
                window.__tilawaPilotError = loadError;
                showDiagnostics('stage: fallback\n' + (loadError?.stage || '-') + ': ' + (loadError?.message || '-'));

                return;
            }
            window.__tilawaPilotError = loadError;

            const detail = [
                'stage: ' + (loadError?.stage || '-'),
                'name: ' + (loadError?.name || '-'),
                'message: ' + (loadError?.message || '-'),
                'cause: ' + (loadError?.cause?.message || loadError?.cause || '-'),
                'online: ' + navigator.onLine,
                'tier: ' + requestedTier,
            ].join('\n');

            showDiagnostics(detail);
            say('تعذّر تجهيز السماع — ينزّل مرة وحدة (~50 ميجا)، فجرّبه على واي فاي واضغط المايك ثاني. وتقدر تكشف الآية وتقيّمها يدوياً.');

            return;
        }

        if (state.runToken !== token) {
            // تم الإيقاف أثناء تحميل المحرك — ما نكمل ولا نفتح المايك
            try {
                await state.tilawa?.dispose?.();
            } catch (error) {
                // تجاهل
            }
            state.tilawa = null;
            progressWrap.classList.add('hidden');
            startBtn.disabled = false;

            return;
        }

        progressWrap.classList.add('hidden');
        say('بدأ الاستماع… اتلُ الآيات بصوت واضح.');

        const session = state.tilawa.startMemorization(
            {
                surah: Number(root.dataset.surah),
                fromAyah: Number(root.dataset.from),
                toAyah: Number(root.dataset.to),
            },
            { confirm: { after: 'next-word' } },
        );

        state.session = session;
        session.subscribe(handleEvent);

        try {
            state.mic = await state.tilawa.listen(session, {
                ...(prepared ? { prepared } : {}),
                onLevel: showLevel,
            });
            prepared = null;
        } catch (error) {
            prepared?.release?.();
            await microphoneFailed(error);

            return;
        }

        if (state.runToken !== token) {
            try {
                await state.mic?.stop();
            } catch (error) {
                // تجاهل
            }
            state.mic = null;
            progressWrap.classList.add('hidden');
            startBtn.disabled = false;

            return;
        }

        state.running = true;
        startBtn.classList.add('hidden');
        stopBtn.classList.remove('hidden');
        lockLegacyMic(true);
        startLive();

        levelWrap.classList.remove('hidden');

        if (preparedStream) {
            // على الجوال ينقطع المايك أحياناً (مكالمة/تطبيق ثاني) — نوضّح السبب بدل سكوت
            preparedStream.getAudioTracks?.()[0]?.addEventListener('ended', () => {
                if (!state.running) return;

                say('انقطع اتصال المايك — اضغط المايك من جديد.');
                stop(false);
            });
        }
    }

    function closeLegacyLibraryPanel() {
        if (!libraryMode) return;

        document.getElementById('tasmee-panel')?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        document.querySelectorAll('.ayah-item .quran-text').forEach((element) => {
            element.classList.remove('blur-sm', 'select-none');
        });
    }

    async function stop(announce = true) {
        // يُلغي أي بدء لسا شغّال (تحميل محرك/انتظار مايك)
        state.runToken += 1;
        state.running = false;
        stopLive();

        window.clearTimeout(state.fastTimer);
        window.clearInterval(state.reminderTimer);

        if (state.fallback) {
            const recognition = state.fallback;
            state.fallback = null;

            try {
                recognition.onend = null;
                recognition.stop();
            } catch (error) {
                // تجاهل
            }
        }


        if (state.currentSlide !== -1) rateSlide(state.currentSlide);

        try {
            await state.mic?.stop();
        } catch (error) {
            // تجاهل
        }
        state.mic = null;

        try {
            state.session?.dispose?.();
        } catch (error) {
            // تجاهل
        }
        state.session = null;

        try {
            state.tilawa?.dispose?.();
        } catch (error) {
            // تجاهل
        }
        state.tilawa = null;

        lockLegacyMic(false);
        startBtn.classList.remove('hidden');
        startBtn.disabled = false;
        stopBtn.classList.add('hidden');

        if (announce) {
            say('توقف التسميع — اضغط المايك للبدء من جديد، وتقدر تكشف الآية أو تقييمها يدوياً.');
        }
    }

    // نحمّل حزمة المحرك أثناء وقت الفراغ (‏~287KB مضغوطة) حتى نقدر نحجز الميكروفون
    // داخل نفس ضغطة الزر، بلا ما تتأخر الصفحة عند أول فتح.
    const preloadSdk = () => {
        import('@tilawa/core/web')
            .then((sdk) => {
                state.sdk = sdk;
            })
            .catch(() => {});
    };

    // على الجوال ما نحمّل الحزمة الثقيلة مسبقاً: التسميع يبدأ بتعرّف المتصفح،
    // وتنزيلها في الخلفية يستهلك من نت المستخدم بلا فائدة.
    if (!preferFastEngine()) {
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(preloadSdk, { timeout: 4000 });
        } else {
            window.setTimeout(preloadSdk, 1500);
        }
    }

    // أي خطأ غير متوقع ما يخلي الزر معلّق للأبد
    startBtn.addEventListener('click', () => {
        start().catch((error) => {
            console.error('[tilawa-pilot] start failed', error);
            progressWrap.classList.add('hidden');
            startBtn.disabled = false;
            say('صار خطأ غير متوقع — اضغط المايك مرة ثانية.');
        });
    });
    stopBtn.addEventListener('click', () => stop());
    window.tilawaPilotStop = () => stop(false);

    if (libraryMode) {
        window.tilawaLibraryStart = () => {
            if (state.running || libraryStartPromise) return libraryStartPromise;

            closeLegacyLibraryPanel();

            libraryStartPromise = start().finally(() => {
                libraryStartPromise = null;
            });

            return libraryStartPromise;
        };
        window.tilawaLibraryStop = () => stop();
        window.tilawaLibraryIsRunning = () => state.running || Boolean(libraryStartPromise);

        // المكتبة لها زران مختلفان (التسميع المباشر ولوحة السورة).
        // نربطهما هنا مباشرة حتى لا يعتمد التشغيل على مستمع SpeechRecognition القديم.
        document.querySelectorAll('#inline-mic, #tasmee-mic').forEach((button) => {
            button.addEventListener('click', () => {
                if (state.running) {
                    stop();
                    return;
                }

                window.tilawaLibraryStart().catch((error) => {
                    console.error('[tilawa-pilot] library start failed', error);
                    say('تعذر بدء التسميع — اسمحي بالمايك وانتظري تحميل المحرك ثم حاولي مرة أخرى.');
                });
            });
        });
    }

    window.addEventListener('pagehide', () => {
        if (state.running) stop();
    });
}
