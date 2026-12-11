// تسميع بالصوت على متصفح المستخدم (بدون أي محرك خارجي أو تنزيل)
// يتابع القارئ آية بكلمة، ويعلّم الكلمة الناقصة أو المختلفة.
//
// المحرك هو SpeechRecognition المدمج في كروم/سفاري: يلتقط أول بأول بلا تنزيل،
// ويُعاد تشغيله تلقائياً لأن كروم يقطع الجلسة بعد صمت.

const root = document.getElementById('tilawa-pilot');

if (root) {
    const startBtn = root.querySelector('[data-tilawa-start]');
    const stopBtn = root.querySelector('[data-tilawa-stop]');
    const statusEl = root.querySelector('[data-tilawa-status]');
    const liveWrap = root.querySelector('[data-tilawa-live]');
    const liveText = root.querySelector('[data-tilawa-live-text]');
    const levelWrap = root.querySelector('[data-tilawa-level-wrap]');
    const levelBar = root.querySelector('[data-tilawa-level]');
    const micTestBtn = root.querySelector('[data-tilawa-mic-test]');

    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;

    // الحروف المقطّعة تُعرض مكتملة ولا تُطلب من القارئ
    const DISCONNECTED = ['الم', 'المص', 'المر', 'كهيعص', 'طه', 'طسم', 'طس', 'يس', 'ص', 'حم', 'عسق', 'حمعسق', 'ق', 'ن'];

    const slides = Array.from(document.querySelectorAll('.recite-ayah'));
    const slideWords = [];

    const state = {
        running: false,
        recognition: null,
        restartTimer: null,
        restartFailures: 0,
        silentRestarts: 0,
        interimConsumed: new Map(),
        slide: 0,
        pointer: 0,
        attempts: 0,
        mistakes: {},
        lastHeardAt: 0,
        heardAny: false,
        lastLiveWriteAt: 0,
        advanceTimer: null,
        token: 0,
        lastMistakeAt: 0,
    };

    function say(text) {
        if (statusEl) statusEl.textContent = text;
    }

    function liveLine(text) {
        if (liveText) liveText.textContent = text;
    }

    // ===== تطبيع الكلمات ومطابقتها =====

    function normalizeArabic(input) {
        return (input || '')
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

    slides.forEach((slide, index) => {
        const list = [];

        slide.querySelectorAll('.recite-word').forEach((span) => {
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

    const wordsOf = (index) => slideWords[index] || [];

    function revealSlide(index) {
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

    function focusSlide(index) {
        state.slide = index;
        revealSlide(index);
        slides[index]?.scrollIntoView({ behavior: 'smooth', block: 'center' });

        const bar = document.getElementById('progress-bar');
        const text = document.getElementById('progress-text');

        if (bar) bar.style.width = (((index + 1) / slides.length) * 100) + '%';
        if (text) text.textContent = `${index + 1} من ${slides.length}`;
    }

    function markOk(entry) {
        entry.span.classList.remove('is-hidden', 'is-bad');
        entry.span.classList.add('is-ok');
    }

    function markMissed(entry) {
        entry.span.classList.remove('is-hidden', 'is-ok');
        entry.span.classList.add('is-bad');

        // بعد التنبيه ترجع الكلمة مخفية حتى يعيدها القارئ —
        // إلا إذا قرأها بشكل صحيح في هذه الأثناء فلا نخفيها عنه
        window.setTimeout(() => {
            if (entry.span.classList.contains('is-ok')) {
                entry.span.classList.remove('is-bad');

                return;
            }

            entry.span.classList.remove('is-bad');
            entry.span.classList.add('is-hidden');
        }, 1800);
    }

    function rateSlide(index) {
        const mistakes = state.mistakes[index] || 0;
        const rating = mistakes === 0 ? 'perfect' : mistakes <= 2 ? 'good' : 'needs_work';

        slides[index]?.querySelector(`.recite-rating-btn[data-rating="${rating}"]`)?.click();
    }

    function finishSlide(index) {
        const list = wordsOf(index);

        list.forEach((entry) => {
            entry.span.classList.remove('is-hidden', 'is-bad');
            entry.span.classList.add('is-ok');
        });

        const heard = slides[index]?.querySelector('.recite-heard');
        if (heard) {
            heard.textContent = 'ما شاء الله! أتممت الآية.';
            heard.classList.remove('text-rosookh-textMuted', 'text-rosookh-primary');
            heard.classList.add('text-rosookh-leaf');
        }

        rateSlide(index);
        liveLine('سمعناك ✓ — الآية كاملة.');

        if (index >= slides.length - 1) {
            say('سمعناك ✓ — اضغط «إيقاف» عند الانتهاء.');
            return;
        }

        // ننتقل للآية التالية تلقائياً بعد لحظة
        window.clearTimeout(state.advanceTimer);
        state.advanceTimer = window.setTimeout(() => {
            if (!state.running) return;

            const next = index + 1;

            state.mistakes[next] = 0;
            state.lastMistakeAt = 0;

            wordsOf(next).forEach((entry) => {
                entry.span.classList.remove('is-ok', 'is-bad');
                entry.span.classList.add('is-hidden');
            });

            state.pointer = 0;
            state.attempts = 0;
            focusSlide(next);
            liveLine('كمّل الآية التالية…');
            say('الآية التالية — اتلُ بصوت واضح.');
        }, 1500);
    }

    // قاعدة الالتقاط:
    //  - المؤقت لا يلوّن أحمر ولا يحرّك المؤشر إلا عند تطابق.
    //  - لو لم تطابق الكلمة التالية نبحث عنها في الكلمات القادمة (٣ كلمات)،
    //    لأن المتعرّف كثيراً ما يدمج كلمة أو يقفزها.
    function consumeWords(heardWords, isFinal, quiet = false) {
        const index = state.slide;
        const list = wordsOf(index);
        const lastWord = heardWords[heardWords.length - 1];
        let processed = 0;

        for (const word of heardWords) {
            if (!state.running) break;
            if (state.pointer >= list.length) break;

            const current = list[state.pointer];
            const next = list[state.pointer + 1];

            if (isMatch(word, current.norm)) {
                processed++;
                markOk(current);
                state.pointer++;
                state.attempts = 0;
            } else if (next && word === current.norm + next.norm) {
                processed++;
                markOk(current);
                markOk(next);
                state.pointer += 2;
                state.attempts = 0;
            } else if (state.pointer > 0 && isMatch(word, list[0].norm)) {
                // بداية جديدة: أعاد الآية من أولها
                processed++;
                state.attempts = 0;
                state.pointer = 0;

                state.mistakes[index] = 0;

                list.forEach((entry, i) => {
                    if (i > 0) {
                        entry.span.classList.remove('is-ok', 'is-bad');
                        entry.span.classList.add('is-hidden');
                    }
                });

                markOk(list[0]);
                state.pointer = 1;
            } else if (state.pointer > 0 && isMatch(word, list[state.pointer - 1].norm)) {
                // تكرار للكلمة السابقة
                processed++;
            } else if (!isFinal && word === lastWord) {
                // آخر كلمة في نتيجة مؤقتة قد تكون نصف منطوقة — ننتظر النهائية
                break;
            } else {
                let ahead = 0;

                for (let step = 1; step <= 3 && state.pointer + step < list.length; step++) {
                    if (isMatch(word, list[state.pointer + step].norm)) {
                        ahead = step;
                        break;
                    }
                }

                if (ahead > 0) {
                    processed++;

                    for (let step = 0; step < ahead; step++) {
                        markMissed(list[state.pointer + step]);
                        state.mistakes[index] = (state.mistakes[index] || 0) + 1;
                    }

                    state.pointer += ahead;
                    markOk(list[state.pointer]);
                    state.pointer++;
                    state.attempts = 0;
                } else if (!isFinal) {
                    // نتيجة مؤقتة غير مستقرة — لا نحكم عليها
                    processed++;
                } else if (quiet) {
                    // إعادة فحص آخر كلمة بعد تصحيح المتعرّف: نقبل المطابقة فقط بلا تنبيه
                    break;
                } else {
                    // كلمة مفهومة لكنها ليست المطلوبة: نعلّمها حمراء ونوضّح الصحيحة
                    processed++;
                    state.attempts++;

                    if (Date.now() - (state.lastMistakeAt || 0) > 2000) {
                        state.lastMistakeAt = Date.now();
                        state.mistakes[index] = (state.mistakes[index] || 0) + 1;
                        markMissed(current);

                        const heard = slides[index]?.querySelector('.recite-heard');
                        if (heard) {
                            heard.textContent = `سمعنا «${word}» — الكلمة المطلوبة «${current.span.textContent}».`;
                            heard.classList.remove('text-rosookh-leaf');
                            heard.classList.add('text-rosookh-primary');
                        }

                        say(`سمعنا «${word}» — الكلمة المطلوبة «${current.span.textContent}».`);
                    }
                }
            }

            if (state.pointer >= list.length) {
                finishSlide(index);
                break;
            }
        }

        return processed;
    }

    // ===== تشغيل/إعادة تشغيل محرك المتصفح =====

    function bootRecognition() {
        if (!state.running || !SR) return;

        state.interimConsumed = new Map();
        state.lastHeardAt = Date.now();
        window.clearTimeout(state.restartTimer);
        state.restartTimer = null;

        if (state.recognition) {
            try {
                state.recognition.onend = null;
                state.recognition.abort();
            } catch (error) {
                // تجاهل
            }
        }

        const engine = new SR();
        state.recognition = engine;

        // العربية العامة تعمل على أجهزة أندرويد أكثر من ar-SA التي قد تبدأ صامتة
        engine.lang = 'ar';
        // على أندرويد continuous=true كثيراً ما يفتح جلسة ما تلقط ولا كلمة،
        // فنعتمد جلسة واحدة مع إعادة التشغيل من onend.
        engine.continuous = !/Android/i.test(navigator.userAgent || '');
        engine.interimResults = true;
        engine.maxAlternatives = 1;

        // لو ما بدأ الالتقاط فعلياً نوضّح السبب بدل زر يبدو ميتاً
        let started = false;
        const startGuard = window.setTimeout(() => {
            if (state.recognition !== engine || started) return;

            say('ما قدرنا نبدأ التعرّف الصوتي على هذا المتصفح — افتح الموقع في كروم وأعد المحاولة.');
            stop(false);
        }, 8000);

        engine.onstart = () => {
            if (state.recognition !== engine) return;

            started = true;
            window.clearTimeout(startGuard);
            state.interimConsumed = new Map();
            state.lastHeardAt = Date.now();
            state.restartFailures = 0;
            state.silentRestarts = 0;
        };

        engine.onresult = (event) => {
            if (state.recognition !== engine) return;

            state.lastHeardAt = Date.now();
            state.heardAny = true;
            state.noSpeech = 0;
            liveWrap?.classList.remove('hidden');

            let interim = '';

            for (let i = event.resultIndex; i < event.results.length; i++) {
                const result = event.results[i];
                const transcript = result[0]?.transcript || '';
                const heardWords = normalizeArabic(transcript).split(' ').filter(Boolean);
                const already = state.interimConsumed.get(i) || 0;

                // المتعرّف قد يصحّح النتيجة النهائية بكلمات أقل من المؤقتة؛
                // نعيد فحص آخر كلمة وحدها بلا تنبيهات حتى لا نُسقطها
                const start = result.isFinal && heardWords.length <= already
                    ? Math.max(0, heardWords.length - 1)
                    : already;
                const quiet = start !== already;

                if (state.running && heardWords.length > start) {
                    const processed = consumeWords(heardWords.slice(start), Boolean(result.isFinal), quiet);
                    state.interimConsumed.set(i, start + processed);
                }

                if (result.isFinal) {
                    state.interimConsumed.delete(i);
                } else {
                    interim += transcript + ' ';
                }
            }

            if (interim.trim() && state.running) {
                // نكتب المؤقت مرة كل نصف ثانية حتى لا ترتجف الواجهة على الجوال
                const now = Date.now();

                if (now - state.lastLiveWriteAt > 500) {
                    state.lastLiveWriteAt = now;
                    liveLine('سمعناك: ' + interim.trim());
                }
            }
        };

        engine.onerror = (event) => {
            if (state.recognition !== engine) return;

            const reason = event.error || '';

            if (reason === 'aborted') return;

            // «لا كلام»: جلسة فاضية — نوضّح للقارئ بدل صمت كامل
            if (reason === 'no-speech') {
                state.noSpeech = (state.noSpeech || 0) + 1;

                if (state.noSpeech === 2) {
                    say('المايك شغّال بس ما وصلنا صوت واضح — قرّب الجهاز، تكلم أعلى، وتأكد أن المايك مش مكتوم.');
                }

                return;
            }

            if (reason === 'not-allowed' || reason === 'service-not-allowed' || reason === 'audio-capture') {
                say('الميكروفون محظور أو مشغول — اسمح به من أيقونة القفل بجانب العنوان، وسكّر أي تطبيق يستخدم المايك.');
                stop(false);

                return;
            }

            if (reason === 'network') {
                say('خدمة التعرّف الصوتي ما وصلها إنترنت — تأكد من الاتصال ثم أعد المحاولة.');
                stop(false);
            }
        };

        engine.onend = () => {
            if (state.recognition !== engine) return;

            state.recognition = null;

            if (!state.running) return;

            scheduleRecognitionRestart();
        };

        try {
            engine.start();
        } catch (error) {
            scheduleRecognitionRestart();
        }
    }

    function scheduleRecognitionRestart() {
        if (!state.running) return;

        state.restartFailures++;

        if (state.restartFailures > 10) {
            stop(false);
            say('انقطع الاتصال بالميكروفون — اضغط «ابدأ التسميع» من جديد.');

            return;
        }

        window.clearTimeout(state.restartTimer);
        state.restartTimer = window.setTimeout(bootRecognition, Math.min(1200, 250 * state.restartFailures));
    }

    // ===== خدمة رسوخ البديلة (تفريغ على السيرفر) =====
    // حين لا ترجع خدمة التعرّف في المتصفح أي كلمة، يسجّل /js/tasmee-server.js مقاطع
    // قصيرة ويرسلها إلى السيرفر ليُفرَّغها، ونكمل بنفس consumeWords.
    var srvActive = false;

    function serverText(text) {
        if (!state.running) return;

        state.heardAny = true;
        state.lastHeardAt = Date.now();

        const words = normalizeArabic(text).split(' ').filter(Boolean);

        if (!words.length) return;

        consumeWords(words, true, true);
        liveLine('سمعناك: ' + text);
        say('التسميع يعمل الآن عبر خدمة رسوخ — تابع التلاوة.');
    }

    function startServerFallback() {
        if (srvActive || !state.running) return false;
        if (!window.TasmeeServer || !window.TasmeeServer.supported()) return false;

        srvActive = true;

        if (state.recognition) {
            try {
                state.recognition.onend = null;
                state.recognition.abort();
            } catch (error) {}
            state.recognition = null;
        }

        window.clearTimeout(state.restartTimer);
        state.restartTimer = null;

        say('خدمة التعرّف في متصفحك ما رجعت كلمات — أسمعك الآن عبر خدمة رسوخ البديلة…');

        window.TasmeeServer.start({
            url: window.__tasmeeSttUrl,
            csrf: (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
            chunkSeconds: 2,
firstChunkSeconds: 1.2,
            onText: serverText,
            onFail: function (status, data) {
                var code = data && data.code ? data.code : '';

                srvActive = false;

                if (code === 'mic_blocked') {
                    say('لم نتمكن من فتح المايك — اسمح به من أيقونة القفل في المتصفح.');
                } else if (status === 503 || code === 'not_configured') {
                    say('خدمة التعرّف في متصفحك ما تعمل، والخدمة البديلة غير مُفعّلة على السيرفر بعد.');
                } else {
                    say('تعذّر تفريغ الصوت من الخدمة البديلة — أعد المحاولة.');
                }

                stop(false);
            },
        }).then(function (started) {
            if (started) return;

            srvActive = false;
            say('لم نتمكن من فتح المايك — اسمح به من أيقونة القفل في المتصفح.');
            stop(false);
        });

        return true;
    }

    // جلسة تبقى مفتوحة بلا أي كلمة = معلّقة؛ نعيد تشغيلها، وبعد محاولتين نوضّح السبب
    window.setInterval(() => {
        if (!state.running || !state.recognition) return;

        // صمت طبيعي أثناء التلاوة ليس عطلاً: لا ننتقل للبديل إلا إذا لم تصل كلمة واحدة أبداً
        if (Date.now() - state.lastHeardAt < 8000) return;

        // خدمة المتصفح ما رجعت أي كلمة منذ الضغط: نتحوّل إلى خدمة رسوخ البديلة
        if (!state.heardAny && startServerFallback()) return;

        // سمعنا كلمات سابقاً: الجلسة فقط طوّلت، نعيد تشغيلها بلا تشخيص عطل
        state.silentRestarts++;

        if (state.silentRestarts >= 2) {
            stop(false);

            if (state.heardAny) {
                say('سمعناك، وبعدها توقف الالتقاط — اضغط المايك مرة أخرى وتابع من حيث وصلت.');
            } else {
                say('المايك شغّال لكن ما وصلنا أي كلام — تأكد أن المتصفح يسمح بالمايك، أو افتح الموقع في كروم محدّث، ثم اضغط «ابدأ التسميع».');
            }

            return;
        }

        bootRecognition();
    }, 4000);

    function stopLive() {
        levelWrap?.classList.add('hidden');
        if (levelBar) levelBar.style.width = '0%';
        liveWrap?.classList.add('hidden');
        liveWrap?.classList.remove('flex');
    }

    function lockAyahMics(locked) {
        document.querySelectorAll('.recite-mic-btn').forEach((btn) => {
            btn.disabled = locked;
            btn.classList.toggle('opacity-40', locked);
        });
    }

    function environmentIssue() {
        const ua = navigator.userAgent || '';

        // متصفحات التطبيقات (واتساب/فيسبوك/إنستغرام…) ما تسمح بالمايك
        if (/FBAN|FBAV|FBIOS|Instagram|Line\/|WhatsApp|Twitter|Snapchat|MicroMessenger|;\s*wv\)/i.test(ua)) {
            return 'افتح رُسوخ من متصفح الجوال نفسه (Safari أو Chrome) — المتصفح اللي جوات واتساب/فيسبوك ما يسمح بالمايك.';
        }

        if (!window.isSecureContext) {
            return 'لازم تفتح الصفحة عبر https حتى يسمح المتصفح بالميكروفون.';
        }

        if (!SR) {
            return 'هذا المتصفح ما يدعم التعرّف الصوتي — افتح رُسوخ في كروم أو سفاري محدّث.';
        }

        return null;
    }

    // يرجّع ستريم المايك (مع مهلة) — المستدعي مسؤول عن إغلاق التراكات
    async function requestMicrophone() {
        const request = navigator.mediaDevices.getUserMedia({ audio: true });
        const timeout = new Promise((_, reject) => {
            window.setTimeout(() => {
                const error = new Error('لم يصل رد من المتصفح بخصوص إذن الميكروفون.');
                error.name = 'MicrophoneError';
                error.reason = 'timeout';
                reject(error);
            }, 20000);
        });

        try {
            return await Promise.race([request, timeout]);
        } catch (error) {
            request.then((late) => late.getTracks().forEach((track) => track.stop())).catch(() => {});

            throw error;
        }
    }

    function showMicrophoneError(error) {
        const reason = error?.reason || '';

        if (error?.name === 'NotAllowedError' || reason === 'denied') {
            say('الميكروفون محظور لهذا الموقع. اضغط أيقونة القفل بجانب العنوان، اختر «السماح»، ثم أعد المحاولة.');

            return;
        }

        if (reason === 'timeout') {
            say('المتصفح لسا ينتظر إذن الميكروفون — اضغط «السماح» ثم جرّب من جديد.');

            return;
        }

        say('ما قدرنا نفتح الميكروفون — تأكد أنه موصول ومش مستخدم بتطبيق ثاني، ثم أعد المحاولة.');
    }

    async function start() {
        if (state.running) return;

        // كل ضغطة بدء لها رقم: لو المستخدم أوقف أثناء انتظار إذن المايك لا نبدأ بعده
        const token = ++state.token;

        const issue = environmentIssue();
        if (issue) {
            say(issue);

            return;
        }

        startBtn.disabled = false;
        startBtn.classList.add('hidden');
        stopBtn.classList.remove('hidden');
        lockAyahMics(true);

        state.running = true;
        state.restartFailures = 0;
        state.silentRestarts = 0;
        state.attempts = 0;
        state.heardAny = false;
        state.lastHeardAt = Date.now();
        state.lastLiveWriteAt = 0;

        liveWrap?.classList.remove('hidden');
        liveWrap?.classList.add('flex');
        liveLine('أنا أسمعك… اتلُ بصوت واضح.');

        const index = Math.max(0, Math.min(slides.length - 1, state.slide || 0));

        // نبدأ من أول كلمة غير مقروءة في الآية الحالية
        const list = wordsOf(index);
        let resumeFrom = 0;

        while (resumeFrom < list.length && list[resumeFrom].span.classList.contains('is-ok')) resumeFrom++;

        state.pointer = resumeFrom >= list.length ? 0 : resumeFrom;

        list.forEach((entry, i) => {
            entry.span.classList.remove('is-bad');

            if (i < state.pointer) {
                entry.span.classList.remove('is-hidden');
                entry.span.classList.add('is-ok');
            } else {
                entry.span.classList.remove('is-ok');
                entry.span.classList.add('is-hidden');
            }
        });

        state.mistakes[index] = 0;
        focusSlide(index);
        say('بدأ التسميع — اقرأ بصوت واضح.');

        // المحرك يبدأ داخل ضغطة الزر نفسها بلا انتظار — شرط أساسي على أندرويد،
        // لأن البدء بعد await يفتح جلسة فاضية ما تلقط ولا كلمة.
        // وممنوع نطلب getUserMedia هنا: على أندرويد يخطف المايك من محرك التعرّف
        // (Chromium 41083534) فيبدأ المحرك بلا صوت.
        bootRecognition();
    }

    function stop(announce = true) {
        srvActive = false;

        if (window.TasmeeServer) window.TasmeeServer.stop();

        state.token += 1;
        state.running = false;
        state.restartFailures = 0;
        window.clearTimeout(state.restartTimer);
        window.clearTimeout(state.advanceTimer);
        state.restartTimer = null;

        if (state.recognition) {
            try {
                state.recognition.onend = null;
                state.recognition.onerror = null;
                state.recognition.stop();
                state.recognition.abort();
            } catch (error) {
                // تجاهل
            }

            state.recognition = null;
        }

        // عند الإيقاف يظهر النص كاملاً حتى لا يبقى مضبباً
        wordsOf(state.slide).forEach((entry) => entry.span.classList.remove('is-hidden'));

        stopLive();
        lockAyahMics(false);
        startBtn.classList.remove('hidden');
        startBtn.disabled = false;
        stopBtn.classList.add('hidden');

        if (announce) say('توقف التسميع — اضغط «ابدأ التسميع» للبدء من جديد.');
    }

    // ===== اختبار الميكروفون (صفحة الكبار) =====

    async function testMicrophone() {
        if (state.running || !micTestBtn) return;

        micTestBtn.disabled = true;
        say('نختبر الميكروفون… اتكلم بصوت عادي 5 ثوان.');

        let stream = null;
        let context = null;

        try {
            stream = await requestMicrophone();
            context = new (window.AudioContext || window.webkitAudioContext)();
            await context.resume?.();
        } catch (error) {
            micTestBtn.disabled = false;
            showMicrophoneError(error);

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

        levelWrap?.classList.remove('hidden');

        const tick = () => {
            analyser.getFloatTimeDomainData(samples);

            let sum = 0;
            for (let i = 0; i < samples.length; i++) sum += samples[i] * samples[i];

            const pct = Math.min(100, Math.round(Math.sqrt(sum / samples.length) * 500));
            peak = Math.max(peak, pct);
            if (levelBar) levelBar.style.width = pct + '%';

            if (Date.now() - startedAt < 5000) raf = window.requestAnimationFrame(tick);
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

            if (levelBar) levelBar.style.width = '0%';
            levelWrap?.classList.add('hidden');
            micTestBtn.disabled = false;

            say(peak >= 10
                ? 'الميكروفون شغال ✓ سمعنا صوتك (مستوى ' + peak + '%). اضغط «ابدأ التسميع».'
                : 'الميكروفون مفتوح بس ما وصلنا صوت — تأكد من اختيار المايك الصحيح أو قرّب منه.');
        }, 5100);
    }

    micTestBtn?.addEventListener('click', testMicrophone);

    startBtn?.addEventListener('click', () => {
        start().catch((error) => {
            console.error('[tilawa-pilot] start failed', error);
            startBtn.disabled = false;
            say('صار خطأ غير متوقع — اضغط «ابدأ التسميع» مرة ثانية.');
        });
    });

    stopBtn?.addEventListener('click', () => stop());

    window.tilawaPilotStop = () => stop(false);

    window.addEventListener('pagehide', () => {
        if (state.running) stop(false);
    });
}
