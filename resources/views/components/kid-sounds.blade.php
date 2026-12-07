@php
    // الترحيب والتحفيز بصيغة تخاطب جنس الطفل: ملفات -boy أو -girl
    $gender = auth()->user()?->profile?->gender === 'male' ? 'boy' : 'girl';

    // نفضّل ملف الجنس ثم wav (نبرة Gemini) قبل mp3 القديمة
    $findKidSound = function (string $name) use ($gender): ?string {
        foreach (['audio/kids/' . $name . '-' . $gender . '.wav', 'audio/kids/' . $name . '.wav', 'audio/kids/' . $name . '-' . $gender . '.mp3', 'audio/kids/' . $name . '.mp3'] as $relative) {
            if (file_exists(public_path($relative))) {
                return $relative;
            }
        }

        return null;
    };

    // بصمة زمنية لكل ملف حتى لا يستخدم المتصفح نسخة قديمة مخزّنة بعد تحديث الأصوات
    $soundUrl = function (string $name) use ($findKidSound): ?string {
        $relative = $findKidSound($name);

        if (! $relative) {
            return null;
        }

        return asset($relative) . '?v=' . (@filemtime(public_path($relative)) ?: 1);
    };

    $kidSounds = [
        'welcome' => $soundUrl('welcome'),
        'success' => array_values(array_filter([
            $soundUrl('success-1'),
            $soundUrl('success-2'),
            $soundUrl('success-3'),
        ])),
        'encourage' => array_values(array_filter([
            $soundUrl('encourage-1'),
            $soundUrl('encourage-2'),
        ])),
        'planComplete' => $soundUrl('plan-complete'),
    ];
@endphp

<div hidden data-kid-sounds='@json($kidSounds)' aria-hidden="true"></div>

<script>
(() => {
    const config = JSON.parse(document.querySelector('[data-kid-sounds]').dataset.kidSounds);
    const WELCOME_KEY = 'rosookh.kid.welcome.play';
    const MUTED_KEY = 'rosookh.kid.sounds.muted';
    let lastFile = null;
    let element = null;

    const readMuted = () => {
        try {
            return localStorage.getItem(MUTED_KEY) === '1';
        } catch (error) {
            return false;
        }
    };

    let muted = readMuted();

    const pick = (group) => {
        const files = Array.isArray(config[group]) ? config[group] : [config[group]].filter(Boolean);
        if (!files.length) return null;

        // لا نكرر نفس المقطع مرتين على التوالي
        const pool = files.length > 1 ? files.filter(f => f !== lastFile) : files;
        const file = pool[Math.floor(Math.random() * pool.length)];
        lastFile = file;

        return file;
    };

    const playFile = (src) => {
        if (!src || muted) return false;

        try {
            if (!element) {
                element = new Audio();
                element.preload = 'auto';
                element.volume = 0.9;
            }

            element.pause();
            element.currentTime = 0;
            element.src = src;

            const attempt = element.play();
            if (attempt && typeof attempt.catch === 'function') {
                attempt.catch(() => { /* المتصفح منع التشغيل التلقائي — ننتظر أول تفاعل */ });
            }

            return true;
        } catch (error) {
            return false;
        }
    };

    const play = (group) => playFile(pick(group));

    const hasPlayedWelcome = () => {
        try {
            return sessionStorage.getItem(WELCOME_KEY) === '1';
        } catch (error) {
            return false;
        }
    };

    const markWelcomePlayed = () => {
        try {
            sessionStorage.setItem(WELCOME_KEY, '1');
        } catch (error) {
            // التخزين محجوب — لا مشكلة، سنحاول في الصفحة القادمة
        }
    };

    /**
     * يشغّل ملفاً وينتظر حدث «playing» فعلياً.
     * مهم: منع التنقّل السريع للصفحة كان يوقف الصوت، ولا نعتبره مشغّلاً إلا إذا بدأ فعلاً.
     */
    const playAndWait = (src) => new Promise((resolve) => {
        let settled = false;
        const finish = (ok) => {
            if (settled) return;
            settled = true;
            resolve(ok);
        };

        try {
            const audio = new Audio(src);
            audio.preload = 'auto';
            audio.volume = 0.9;
            audio.addEventListener('playing', () => finish(true), { once: true });
            audio.addEventListener('error', () => finish(false), { once: true });

            const attempt = audio.play();

            if (attempt && typeof attempt.catch === 'function') {
                attempt.catch(() => finish(false));
            }
        } catch (error) {
            finish(false);
        }
    });

    let welcomeArmed = false;

    const welcome = () => {
        if (!config.welcome || muted || hasPlayedWelcome()) return;

        playAndWait(config.welcome).then((played) => {
            if (played) {
                markWelcomePlayed();
            } else {
                // المتصفح منع التشغيل التلقائي — ننتظر أول تفاعل حقيقي
                armFirstInteraction();
            }
        });
    };

    // بعض المتصفحات تمنع الصوت قبل تفاعل المستخدم: نشغّل الترحيب عند أول لمسة
    const armFirstInteraction = () => {
        if (muted || welcomeArmed || hasPlayedWelcome()) return;
        welcomeArmed = true;

        const handler = () => {
            document.removeEventListener('pointerdown', handler);
            document.removeEventListener('keydown', handler);
            document.removeEventListener('touchstart', handler);
            welcomeArmed = false;

            if (muted || hasPlayedWelcome()) return;
            welcome();
        };

        document.addEventListener('pointerdown', handler);
        document.addEventListener('keydown', handler);
        document.addEventListener('touchstart', handler, { passive: true });
    };

    const syncToggle = () => {
        document.querySelectorAll('[data-kid-sounds-toggle]').forEach(button => {
            button.setAttribute('aria-pressed', muted ? 'true' : 'false');
            button.setAttribute('title', muted ? 'تشغيل الأصوات' : 'إيقاف الأصوات');
            button.setAttribute('aria-label', muted ? 'تشغيل الأصوات' : 'إيقاف الأصوات');
            button.querySelector('[data-kid-sounds-icon="on"]')?.classList.toggle('hidden', muted);
            button.querySelector('[data-kid-sounds-icon="off"]')?.classList.toggle('hidden', ! muted);
        });
    };

    const setMuted = (value) => {
        muted = Boolean(value);

        try {
            localStorage.setItem(MUTED_KEY, muted ? '1' : '0');
        } catch (error) {
            // التخزين محجوب — الكتم يسري على هذه الصفحة فقط
        }

        if (muted && element) {
            element.pause();
        }

        syncToggle();

        // تأكيد سماعي عند إعادة التشغيل (تفاعل مستخدم مسموح)
        if (! muted) {
            play('success');

            // لو كان الترحيب لم يُشغّل في هذه الجلسة (لأن الأصوات كانت مكتومة) نشغّله الآن
            if (! hasPlayedWelcome()) {
                window.setTimeout(welcome, 900);
            }
        }
    };

    const pause = () => {
        if (!element) return;

        try {
            element.pause();
        } catch (error) {
            // تجاهل
        }
    };

    window.KidSounds = {
        play,
        pause,
        welcome,
        setMuted,
        isMuted: () => muted,
        toggle: () => setMuted(! muted),
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-kid-sounds-toggle]');
        if (!button) return;

        event.preventDefault();
        setMuted(! muted);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncToggle, { once: true });
    } else {
        syncToggle();
    }

    // صفحة الحكاية فيها سرد صوتي: لا نشغّل ترحيباً فوقه (ويبقى الترحيب للوحة الطفل)
    const onStoryPage = !!document.querySelector('[data-story-player]');

    if (onStoryPage) {
        // لا شيء: الحكاية تُشغّل السرد بنفسها
    } else if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', welcome, { once: true });
    } else {
        welcome();
    }
})();
</script>
