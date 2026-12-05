<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>تركيب رُسوخ</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 2rem 1rem;
            font-family: "Segoe UI", Tahoma, sans-serif;
            background: #f6f3ec;
            color: #2b2b2b;
            line-height: 1.7;
        }
        main { max-width: 720px; margin: 0 auto; }
        h1 { font-size: 1.6rem; margin: 0 0 .5rem; color: #2f6b4f; }
        p.lead { margin: 0 0 1.5rem; color: #666; }
        .card {
            background: #fff;
            border: 1px solid #e3ddd0;
            border-radius: 14px;
            padding: 1.25rem;
            margin-bottom: 1rem;
        }
        label { display: block; font-weight: 600; margin-bottom: .35rem; }
        input {
            width: 100%;
            padding: .65rem .8rem;
            border: 1px solid #d8d2c4;
            border-radius: 10px;
            font: inherit;
            margin-bottom: .75rem;
        }
        button {
            padding: .7rem 1.4rem;
            border: 0;
            border-radius: 10px;
            background: #2f6b4f;
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }
        button:disabled { opacity: .5; cursor: not-allowed; }
        ol { padding-inline-start: 1.2rem; margin: 0; }
        li { margin-bottom: .6rem; }
        .state { font-size: .85rem; color: #888; }
        .ok { color: #2f6b4f; font-weight: 700; }
        .fail { color: #a33; font-weight: 700; }
        pre {
            background: #1f2421;
            color: #e6efe9;
            padding: 1rem;
            border-radius: 10px;
            overflow: auto;
            max-height: 320px;
            direction: ltr;
            text-align: left;
            font-size: .8rem;
            white-space: pre-wrap;
        }
    </style>
</head>
<body>
<main>
    <h1>تركيب رُسوخ</h1>
    <p class="lead">صفحة تعمل مرة واحدة على استضافة بلا SSH. بعد اكتمالها تُقفل تلقائياً ولا تعمل مرة أخرى.</p>

    <div class="card">
        <label for="token">مفتاح التركيب (INSTALL_TOKEN من ملف .env)</label>
        <input id="token" type="password" value="{{ $token }}" autocomplete="off" dir="ltr">
        <button id="start" type="button">ابدأ التركيب</button>
        <p class="state" id="state">لا تغلق الصفحة أثناء الاستيراد — قد يستغرق دقيقتين.</p>
    </div>

    <div class="card">
        <ol id="steps">
            @foreach ($steps as $key => $label)
                <li data-step="{{ $key }}">
                    {{ $label }}
                    <span class="state" data-state>بانتظار البدء</span>
                </li>
            @endforeach
        </ol>
    </div>

    <pre id="log" hidden></pre>
</main>

<script>
    const STEPS = @json(array_keys($steps));
    const tokenInput = document.getElementById('token');
    const startButton = document.getElementById('start');
    const stateLine = document.getElementById('state');
    const logBox = document.getElementById('log');

    function setState(step, text, className) {
        const item = document.querySelector(`li[data-step="${step}"] [data-state]`);
        if (!item) return;
        item.textContent = text;
        item.className = 'state ' + (className || '');
    }

    function appendLog(text) {
        logBox.hidden = false;
        logBox.textContent += text + '\n';
        logBox.scrollTop = logBox.scrollHeight;
    }

    async function runStep(step) {
        const response = await fetch(@json(route('install.run')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ step, token: tokenInput.value.trim() }),
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok || !data.ok) {
            throw new Error(data.message || `HTTP ${response.status}`);
        }

        return data;
    }

    async function runAll() {
        startButton.disabled = true;
        stateLine.textContent = 'جارٍ التركيب…';

        for (const step of STEPS) {
            setState(step, 'جارٍ التنفيذ…');

            let attempt = 0;
            let done = false;

            while (attempt < 2 && !done) {
                attempt++;
                try {
                    const data = await runStep(step);
                    setState(step, 'تم ✓', 'ok');
                    appendLog(`[${step}] ${data.output || 'ok'}`);
                    done = true;
                } catch (error) {
                    if (attempt >= 2) {
                        setState(step, 'فشل — أعد المحاولة', 'fail');
                        stateLine.textContent = 'توقّف التركيب عند خطوة: ' + step;
                        appendLog(`[${step}] خطأ: ${error.message}`);
                        startButton.disabled = false;
                        return;
                    }

                    appendLog(`[${step}] إعادة محاولة…`);
                }
            }
        }

        stateLine.innerHTML = '<span class="ok">اكتمل التركيب.</span> احذف INSTALL_TOKEN من .env ثم احذف صفحة التركيب.';
        startButton.hidden = true;
    }

    startButton.addEventListener('click', runAll);
</script>
</body>
</html>
