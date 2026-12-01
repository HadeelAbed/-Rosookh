import { createTilawa } from '@tilawa/core/web';

const logEl = document.querySelector('#log');
const bootBtn = document.querySelector('#boot');
const micBtn = document.querySelector('#mic');
const barEl = document.querySelector('#bar');
const pctEl = document.querySelector('#pct');

window.__spike = { status: 'idle' };

function log(message) {
    const line = document.createElement('div');
    line.textContent = message;
    logEl.appendChild(line);
    console.log('[spike]', message);
}

function patch(values) {
    Object.assign(window.__spike, values);
}

function describe(error) {
    return [error?.stage, error?.reason, error?.message].filter(Boolean).join(' / ') || String(error);
}

bootBtn.addEventListener('click', async () => {
    bootBtn.disabled = true;
    patch({ status: 'loading' });
    log('بدأ تحميل المحرك…');

    const tier = new URLSearchParams(location.search).get('tier') || 'auto';
    const started = performance.now();

    try {
        const tilawa = await createTilawa({
            tier,
            onProgress: (progress) => {
                const pct = Math.round((progress.fraction || 0) * 100);
                barEl.style.width = pct + '%';
                pctEl.textContent = pct + '% · ' + (progress.stage || '');
                patch({ fraction: progress.fraction, stage: progress.stage });
            },
        });

        const ms = Math.round(performance.now() - started);
        window.__tilawa = tilawa;

        patch({
            status: 'ready',
            ms,
            model: tilawa.model,
            fallbacks: tilawa.model?.fallbacks,
        });

        log(`جاهز خلال ${(ms / 1000).toFixed(1)} ثانية`);
        log(`tier: ${tilawa.model?.tier || '?'} · backend: ${tilawa.model?.backend || '?'} · الموديل: ${tilawa.model?.id || '?'}`);
        micBtn.disabled = false;
    } catch (error) {
        patch({ status: 'error', error: describe(error) });
        log('فشل التحميل: ' + describe(error));
    }
});

micBtn.addEventListener('click', async () => {
    if (!window.__tilawa) return;

    micBtn.disabled = true;
    log('فتح الميكروفون…');

    try {
        const session = window.__tilawa.startMemorization({ surah: 1, fromAyah: 1, toAyah: 7 }, { confirm: { after: 'next-word' } });

        window.__spikeSession = session;

        session.subscribe((event) => {
            if (event.type === 'capabilities') {
                log('capabilities: backend=' + (event.backend || '?') + ' · unsupported=' + JSON.stringify(event.unsupported || []));
            }

            if (event.type === 'position' && event.state !== 'acquiring') {
                log('position: ' + event.state + ' · expected=' + JSON.stringify(event.expected || null) + ' · observed=' + JSON.stringify(event.observed?.[0]?.word || null));
            }

            if (event.type === 'checker' && event.state === 'confirmed') {
                log('خطأ مؤكد: ' + event.errorClass + ' عند ' + JSON.stringify(event.location || null));
            }
        });

        const mic = await window.__tilawa.listen(session);
        window.__spikeMic = mic;
        log('الميكروفون مفتوح — اتلُ الفاتحة.');
    } catch (error) {
        patch({ micError: describe(error) });
        log('فشل الميكروفون: ' + describe(error));
    }
});
