// تسجيل وإرسال الصوت إلى خدمة التسميع البديلة على السيرفر.
//
// يُستخدم حين لا ترجع خدمة التعرّف داخل المتصفح أي كلمة (بعض أجهزة أندرويد).
// الملف عادي (بلا بناء) حتى تحمّله كل صفحات التسميع بنفس السطر:
//   <script src="/js/tasmee-server.js"></script>
//
// واجهته:
//   TasmeeServer.supported()
//   TasmeeServer.start({ url, csrf, chunkSeconds, firstChunkSeconds, holdLastWord, onText, onStatus, onFail, onStart })
//   TasmeeServer.stop()
//   TasmeeServer.isActive()
//   TasmeeServer.broken() / rememberBroken() / forgetBroken()  ← يتذكّر الجهاز الذي تعطّلت فيه خدمة المتصفح
//
// السرعة: التسجيل لا ينتظر الشبكة — نبدأ المقطع التالي فوراً ويُرفع السابق في الخلفية
// (بالترتيب)، ويُرسل الصوت ثنائياً كما هو بلا تحويل base64 الذي يُثقل الجوال.

(function () {
    'use strict';

    var FLAG = 'rosookh.tasmee.browserSttBroken';

    var state = {
        active: false,
        stream: null,
        audio: null,
        analyser: null,
        meter: null,
        timer: null,
        pending: '',
        flushTimer: null,
        opts: null,
        run: 0,
        uploads: Promise.resolve(),
    };

    function supported() {
        return !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder);
    }

    function broken() {
        try {
            return window.localStorage.getItem(FLAG) === '1';
        } catch (error) {
            return false;
        }
    }

    function rememberBroken() {
        try {
            window.localStorage.setItem(FLAG, '1');
        } catch (error) {
            // تجاهل
        }
    }

    function forgetBroken() {
        try {
            window.localStorage.removeItem(FLAG);
        } catch (error) {
            // تجاهل
        }
    }

    function emit(name, a, b) {
        var opts = state.opts;

        if (opts && typeof opts[name] === 'function') {
            try {
                opts[name](a, b);
            } catch (error) {
                // لا نُسقط التسجيل بسبب خطأ في الواجهة
            }
        }
    }

    function pickMime() {
        var list = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];

        for (var i = 0; i < list.length; i++) {
            if (window.MediaRecorder.isTypeSupported && window.MediaRecorder.isTypeSupported(list[i])) {
                return list[i];
            }
        }

        return '';
    }

    function release() {
        window.clearTimeout(state.timer);
        state.timer = null;
        window.clearInterval(state.meter);
        state.meter = null;

        if (state.audio) {
            try {
                state.audio.close();
            } catch (error) {
                // تجاهل
            }
            state.audio = null;
        }

        state.analyser = null;

        if (state.stream) {
            state.stream.getTracks().forEach(function (track) {
                try {
                    track.stop();
                } catch (error) {
                    // تجاهل
                }
            });
            state.stream = null;
        }
    }

    // آخر كلمة محفوظة تنتظر المقطع التالي. لو سكت القارئ ما تصل أبداً،
    // فنرسلها بعد هدوء قصير حتى تكتمل الآية.
    function flushPending() {
        window.clearTimeout(state.flushTimer);
        state.flushTimer = null;

        if (!state.pending) return;

        var word = state.pending;
        state.pending = '';
        emit('onText', word);
    }

    function stop() {
        // قبل الإغلاق: لا نضيّع آخر كلمة
        if (state.active) flushPending();

        state.active = false;
        state.run += 1;
        state.pending = '';
        release();
    }

    function isActive() {
        return state.active;
    }

    // مقطع مستقل في كل مرة: بدء/إيقاف مسجّل جديد يعطي ملفاً كاملاً صالحاً
    function recordChunk(seconds) {
        return new Promise(function (resolve) {
            var parts = [];
            var recorder = null;
            var settled = false;
            var peak = 0;

            function finish(blob) {
                if (settled) return;

                settled = true;
                window.clearInterval(state.meter);
                state.meter = null;

                if (!blob || !blob.size) {
                    resolve(null);

                    return;
                }

                resolve({ blob: blob, peak: peak });
            }

            if (!state.stream) {
                finish(null);

                return;
            }

            // قياس مستوى الصوت: الصمت لا يُرسل لأن تفريغه قد يخترع كلمات
            var buffer = state.analyser ? new Float32Array(state.analyser.fftSize) : null;

            window.clearInterval(state.meter);
            state.meter = state.analyser ? window.setInterval(function () {
                state.analyser.getFloatTimeDomainData(buffer);

                for (var i = 0; i < buffer.length; i++) {
                    var value = Math.abs(buffer[i]);

                    if (value > peak) peak = value;
                }
            }, 120) : null;

            try {
                var type = pickMime();
                recorder = type
                    ? new window.MediaRecorder(state.stream, { mimeType: type })
                    : new window.MediaRecorder(state.stream);
            } catch (error) {
                finish(null);

                return;
            }

            recorder.ondataavailable = function (event) {
                if (event.data && event.data.size) parts.push(event.data);
            };

            recorder.onstop = function () {
                finish(new Blob(parts, { type: recorder.mimeType || 'audio/webm' }));
            };

            try {
                recorder.start();
            } catch (error) {
                finish(null);

                return;
            }

            window.clearTimeout(state.timer);
            state.timer = window.setTimeout(function () {
                try {
                    recorder.stop();
                } catch (error) {
                    finish(null);
                }
            }, seconds * 1000);
        });
    }

    function splitWords(text) {
        return (text || '').replace(/\s+/g, ' ').trim().split(' ').filter(Boolean);
    }

    function applyText(text, runId) {
        if (!state.active || state.run !== runId) return;

        text = (text || '').trim();

        if (!text) return;

        var opts = state.opts || {};

        if (opts.holdLastWord === false) {
            emit('onText', text);

            return;
        }

        var words = splitWords(text);

        if (!words.length) return;

        // آخر كلمة قد تكون نصف كلمة انقطع عند نهاية المقطع — تُرسل مع التالي
        var last = words.pop();
        var joined = state.pending ? state.pending + ' ' + words.join(' ') : words.join(' ');

        state.pending = last;

        if (joined.trim()) emit('onText', joined.trim());

        // لو لم يصل مقطع جديد خلال ١٫٥ ثانية، الكلمة الأخيرة تصل الآن
        window.clearTimeout(state.flushTimer);
        state.flushTimer = window.setTimeout(flushPending, 1500);
    }

    // الصوت يُرسل ثنائياً كما هو (application/octet-stream) بلا base64: أسرع على الجوال
    function upload(chunk, runId) {
        var opts = state.opts || {};

        return window.fetch(opts.url, {
            method: 'POST',
            headers: {
                'Content-Type': 'audio/webm',
                'X-Audio-Type': chunk.blob.type || 'audio/webm',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': opts.csrf || '',
            },
            body: chunk.blob,
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (data) {
                if (!response.ok) {
                    emit('onFail', response.status, data);
                    stop();

                    return;
                }

                applyText(data && data.text ? data.text : '', runId);
            });
        }).catch(function () {
            // شبكة متقطعة: نكمل بالمقطع التالي بدل إيقاف التسميع
        });
    }

    async function loop(runId) {
        var opts = state.opts || {};
        var seconds = opts.chunkSeconds || 2;
        var first = true;

        while (state.active && state.run === runId) {
            if (!state.stream || state.stream.getAudioTracks().every(function (track) {
                return track.readyState === 'ended';
            })) {
                break;
            }

            var chunk = await recordChunk(first && opts.firstChunkSeconds ? opts.firstChunkSeconds : seconds);

            first = false;

            if (!state.active || state.run !== runId) return;
            if (!chunk || chunk.blob.size < 900) continue; // صمت
            if (chunk.peak < 0.012) continue; // بلا صوت مسموع

            // لا ننتظر الرفع: نبدأ المقطع التالي فوراً ويُرسل هذا في الخلفية بالترتيب
            state.uploads = state.uploads.then(function (thisChunk) {
                return upload(thisChunk, runId);
            }.bind(null, chunk));
        }
    }

    async function start(opts) {
        if (state.active || !opts || !opts.url || !supported()) return false;

        state.opts = opts;
        state.pending = '';
        state.active = true;
        state.run += 1;
        state.uploads = Promise.resolve();

        var runId = state.run;

        try {
            state.stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        } catch (error) {
            state.active = false;
            state.stream = null;
            emit('onFail', 0, { code: 'mic_blocked' });

            return false;
        }

        try {
            var AudioCtx = window.AudioContext || window.webkitAudioContext;

            if (AudioCtx) {
                state.audio = new AudioCtx();
                state.analyser = state.audio.createAnalyser();
                state.analyser.fftSize = 512;
                state.audio.createMediaStreamSource(state.stream).connect(state.analyser);

                if (state.audio.state === 'suspended' && state.audio.resume) {
                    state.audio.resume().catch(function () {
                        return undefined;
                    });
                }
            }
        } catch (error) {
            state.audio = null;
            state.analyser = null;
        }

        rememberBroken();
        emit('onStart');

        loop(runId);

        return true;
    }

    window.TasmeeServer = {
        supported: supported,
        start: start,
        stop: stop,
        isActive: isActive,
        broken: broken,
        rememberBroken: rememberBroken,
        forgetBroken: forgetBroken,
    };
})();
