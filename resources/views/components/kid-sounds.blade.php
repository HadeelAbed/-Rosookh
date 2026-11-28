@php
    $kidSounds = [
        'welcome' => asset('audio/kids/welcome.mp3'),
        'success' => [
            asset('audio/kids/success-1.mp3'),
            asset('audio/kids/success-2.mp3'),
            asset('audio/kids/success-3.mp3'),
        ],
        'encourage' => [
            asset('audio/kids/encourage-1.mp3'),
            asset('audio/kids/encourage-2.mp3'),
        ],
        'planComplete' => asset('audio/kids/plan-complete.mp3'),
    ];
@endphp

<div hidden data-kid-sounds='@json($kidSounds)' aria-hidden="true"></div>

<script>
(() => {
    const config = JSON.parse(document.querySelector('[data-kid-sounds]').dataset.kidSounds);
    const WELCOME_KEY = 'rosookh.kid.welcome.play';
    let lastFile = null;
    let element = null;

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
        if (!src) return false;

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
        if (!config.welcome) return;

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
        const handler = () => {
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

    window.KidSounds = { play, welcome };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', welcome, { once: true });
    } else {
        welcome();
    }
})();
</script>
