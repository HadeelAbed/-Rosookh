@php
    // بصمة زمنية للملفات حتى لا يستخدم المتصفح نسخة قديمة مخزّنة بعد تحديث الأصوات
    $soundsVersion = @filemtime(public_path('audio/kids/welcome.mp3')) ?: 1;
    $soundUrl = fn (string $file) => asset('audio/kids/' . $file) . '?v=' . $soundsVersion;

    $kidSounds = [
        'welcome' => $soundUrl('welcome.mp3'),
        'success' => [
            $soundUrl('success-1.mp3'),
            $soundUrl('success-2.mp3'),
            $soundUrl('success-3.mp3'),
        ],
        'encourage' => [
            $soundUrl('encourage-1.mp3'),
            $soundUrl('encourage-2.mp3'),
        ],
        'planComplete' => $soundUrl('plan-complete.mp3'),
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

    const welcome = () => {
        if (!config.welcome || muted) return;

        // ترحيب واحد لكل جلسة تصفح، حتى لا يتكرر مع كل تنقّل
        try {
            if (sessionStorage.getItem(WELCOME_KEY) === '1') return;
        } catch (error) {
            // التخزين محجوب — نكمل بدون تذكّر
        }

        const markPlayed = () => {
            try {
                sessionStorage.setItem(WELCOME_KEY, '1');
            } catch (error) {
                // تجاهل
            }
        };

        try {
            const audio = new Audio(config.welcome);
            audio.preload = 'auto';
            audio.volume = 0.9;
            const attempt = audio.play();

            if (attempt && typeof attempt.then === 'function') {
                attempt.then(markPlayed).catch(() => armFirstInteraction());
            } else {
                markPlayed();
            }
        } catch (error) {
            armFirstInteraction();
        }
    };

    // بعض المتصفحات تمنع الصوت قبل تفاعل المستخدم: نشغّل الترحيب عند أول لمسة
    const armFirstInteraction = () => {
        if (muted) return;

        const handler = () => {
            if (muted) return;
            document.removeEventListener('pointerdown', handler);
            document.removeEventListener('keydown', handler);
            welcome();
            try {
                sessionStorage.setItem(WELCOME_KEY, '1');
            } catch (error) {
                // تجاهل
            }
        };

        document.addEventListener('pointerdown', handler, { once: true });
        document.addEventListener('keydown', handler, { once: true });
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
        if (! muted) play('success');
    };

    window.KidSounds = {
        play,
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

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', welcome, { once: true });
    } else {
        welcome();
    }
})();
</script>
