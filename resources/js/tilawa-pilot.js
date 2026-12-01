// تسميع دقيق على الجهاز (Tilawa) — Pilot
// يشتغل على صفحة التسميع فقط: يتابع القارئ آية بكلمة، ويعلّم الكلمات الناقصة أو المختلفة.
// المحرك يُحمَّل عند الضغط فقط حتى لا يثقل الصفحة.

const root = document.getElementById('tilawa-pilot');

if (root) {
    const startBtn = root.querySelector('[data-tilawa-start]');
    const stopBtn = root.querySelector('[data-tilawa-stop]');
    const statusEl = root.querySelector('[data-tilawa-status]');
    const progressWrap = root.querySelector('[data-tilawa-progress]');
    const barEl = root.querySelector('[data-tilawa-bar]');

    const slides = Array.from(document.querySelectorAll('.recite-ayah'));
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
        running: false,
        currentSlide: -1,
        mistakes: {},
    };

    function say(text) {
        statusEl.textContent = text;
    }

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

    // فحص بديهي قبل تنزيل 68MB: نوضّح للمستخدم ليش ما رح يشتغل بدل رسالة مبهمة.
    function environmentIssue() {
        if (!window.isSecureContext) {
            return 'لازم تفتح الصفحة عبر https أو localhost حتى يسمح المتصفح بالميكروفون.';
        }

        if (typeof BigInt64Array === 'undefined') {
            return 'المتصفح قديم ولا يدعم تشغيل المحرك — استخدم Chrome أو Edge حديث.';
        }

        try {
            const simd = new Uint8Array([0, 97, 115, 109, 1, 0, 0, 0, 1, 5, 1, 96, 0, 1, 123, 3, 2, 1, 0, 10, 10, 1, 8, 0, 65, 0, 253, 15, 253, 98, 11]);
            if (!WebAssembly.validate(simd)) {
                return 'المتصفح ما يدعم WebAssembly SIMD المطلوب للمحرك — استخدم Chrome أو Edge حديث.';
            }
        } catch (error) {
            return 'المتصفح ما يدعم WebAssembly المطلوب للمحرك.';
        }

        return null;
    }

    function wordsOf(index) {
        return Array.from(slides[index]?.querySelectorAll('.recite-word') || []);
    }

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

    function showSlide(index) {
        if (index === state.currentSlide) return;

        slides.forEach((slide, i) => slide.classList.toggle('hidden', i !== index));
        state.currentSlide = index;
        revealSlide(index);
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
            if (span.classList.contains('is-bad')) continue;
            span.classList.remove('is-hidden');
            span.classList.add('is-ok');
        }
    }

    function markMistake(index, wordNumber) {
        const list = wordsOf(index);
        const span = list[Math.max(0, (Number(wordNumber) || 1) - 1)];
        if (!span) return;

        span.classList.remove('is-hidden', 'is-ok');
        span.classList.add('is-bad');

        window.setTimeout(() => {
            span.classList.remove('is-bad');
            span.classList.add('is-ok');
        }, 1800);
    }

    function rateSlide(index) {
        const mistakes = state.mistakes[index] || 0;
        const rating = mistakes === 0 ? 'perfect' : mistakes <= 2 ? 'good' : 'needs_work';

        slides[index]?.querySelector(`.recite-rating-btn[data-rating="${rating}"]`)?.click();
    }

    function handlePosition(expected) {
        if (!expected) return;

        const index = ayahNumbers.indexOf(Number(expected.ayah));
        if (index === -1) return;

        // ما خلّصه القارئ من آيات يتقيّم تلقائياً حسب عدد التنبيهات
        if (state.currentSlide !== -1 && index > state.currentSlide) {
            for (let i = state.currentSlide; i < index; i++) rateSlide(i);
        }

        showSlide(index);
        markWordsUpTo(index, expected.word);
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
        document.querySelectorAll('.recite-mic-btn').forEach((btn) => {
            btn.disabled = locked;
            btn.classList.toggle('opacity-40', locked);
        });
    }

    async function start() {
        if (state.running) return;

        const issue = environmentIssue();
        if (issue) {
            say(issue);

            return;
        }

        if (await microphoneDenied()) {
            say('الميكروفون محظور لهذا الموقع. اضغط أيقونة الميكروفون بجانب العنوان، اختر «السماح»، ثم أعد المحاولة.');

            return;
        }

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

        let loadError = null;

        // جرّب الطبقة المطلوبة، وإذا فشلت جرّب النسخة المصغّرة (25MB) — أحياناً حجم 68MB هو المشكلة.
        const requestedTier = root.dataset.tier || 'auto';
        const tiers = requestedTier === 'lite' ? ['lite'] : [requestedTier, 'lite'];

        for (const tier of tiers) {
            for (let attempt = 1; attempt <= 2; attempt++) {
                try {
                    if (!state.sdk) state.sdk = await import('@tilawa/core/web');

                    state.tilawa = await state.sdk.createTilawa({
                        tier,
                        assetBase: root.dataset.assetBase || undefined,
                        onProgress: (progress) => {
                            const pct = Math.round((progress.fraction || 0) * 100);
                            barEl.style.width = pct + '%';
                            const label = tier === 'lite' ? 'النسخة المصغّرة' : 'المحرك';
                            say(`نحمّل ${label} مرة واحدة… ${pct}%`);
                        },
                    });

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
            say('ما قدرنا نحمّل المحرك. جرّب مرة ثانية، أو ابعت التشخيص الظاهر تحت — التسميع العادي شغّال.');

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
            state.mic = await state.tilawa.listen(session, prepared ? { prepared } : undefined);
            prepared = null;
        } catch (error) {
            prepared?.release?.();
            await microphoneFailed(error);

            return;
        }

        state.running = true;
        startBtn.classList.add('hidden');
        stopBtn.classList.remove('hidden');
        lockLegacyMic(true);
    }

    async function stop(announce = true) {
        state.running = false;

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
            say('توقف التسميع الدقيق — تقدر تشغّله من جديد أو تستخدم المايك العادي.');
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

    if ('requestIdleCallback' in window) {
        window.requestIdleCallback(preloadSdk, { timeout: 4000 });
    } else {
        window.setTimeout(preloadSdk, 1500);
    }

    startBtn.addEventListener('click', start);
    stopBtn.addEventListener('click', () => stop());

    window.addEventListener('pagehide', () => {
        if (state.running) stop();
    });
}
