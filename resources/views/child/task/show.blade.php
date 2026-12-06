<x-layouts.child>
    <style>
        .mic-word { display: inline-block; padding: 0 .15rem; border-radius: .4rem; transition: filter .25s ease, opacity .25s ease, color .25s ease, background-color .25s ease; }
        .mic-word.is-hidden { filter: blur(6px); opacity: .3; user-select: none; }
        .mic-word.is-ok { color: #2F855A; }
        .mic-word.is-bad { color: #fff; background-color: rgba(217, 106, 106, .35); animation: mic-word-shake .35s ease; }
        @keyframes mic-word-shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-3px); }
            75% { transform: translateX(3px); }
        }
    </style>

    @php
        $isDone = $task->status === 'done';
        $defaultAudio = $taskAyahs->firstWhere('audio', '!=', null)['audio'] ?? null;
    @endphp

    <div class="max-w-2xl mx-auto space-y-6">
        @if ($isDone)
            <div class="card rounded-2xl p-5 border-2 border-rosookh-leaf/40 bg-rosookh-leaf/10 text-center">
                <p class="text-2xl mb-1">✅</p>
                <p class="font-heading text-rosookh-text">أنجزت هذه المهمة</p>
                <p class="text-sm text-rosookh-textMuted mt-1">
                    {{ $task->surah->name_ar }} — الآيات {{ $task->ayah_start }}–{{ $task->ayah_end }}
                    @if ($task->completed_at)
                        · {{ $task->completed_at->translatedFormat('j F') }}
                    @endif
                </p>
                <div class="flex flex-wrap justify-center gap-2 mt-3">
                    <a href="{{ route('child.dashboard') }}" class="btn btn-secondary btn-sm">مهامي</a>
                    <a href="{{ route('child.progress.index') }}" class="btn btn-secondary btn-sm">تقدّمي</a>
                </div>
            </div>
        @endif

        <div class="card rounded-2xl p-6 text-center">
            <div class="flex items-center justify-center gap-3 mb-4">
                <span class="text-4xl">{{ $task->surah->name_ar === 'الفاتحة' ? '🌟' : ($task->surah->number <= 10 ? '📖' : '📚') }}</span>
                <div>
                    <h1 class="text-2xl font-heading text-rosookh-primary">{{ $task->surah->name_ar }}</h1>
                    <p class="text-child-sky">آيات {{ $task->ayah_start }} – {{ $task->ayah_end }}</p>
                </div>
            </div>

            <div class="relative w-32 h-32 mx-auto mb-4">
                <svg class="w-full h-full transform -rotate-90">
                    <circle class="text-rosookh-primary/20" cx="64" cy="64" r="58" stroke-width="8" fill="none" stroke="currentColor"></circle>
                    <circle id="progress-ring" class="text-rosookh-primary" cx="64" cy="64" r="58" stroke-width="8" fill="none" stroke="currentColor"
                            stroke-dasharray="364" stroke-dashoffset="364" style="transition: stroke-dashoffset 0.5s ease-out;"></circle>
                </svg>
                <div class="absolute inset-0 flex items-center justify-center">
                    <span id="progress-percent" class="text-2xl font-bold text-rosookh-primary">0%</span>
                </div>
            </div>

            <p class="text-child-sky" id="step-text">الخطوة 1 من 3: استمع</p>
            @if ($plan)
                <p class="text-xs text-rosookh-textMuted mt-1">{{ $plan->name }} · أنجزت {{ round($planProgress) }}٪</p>
            @endif
        </div>

        <div class="grid grid-cols-3 gap-3" id="step-indicators">
            <button type="button" class="step-indicator p-4 rounded-xl border-2 bg-white border-rosookh-primary/25" data-step="1">
                <span class="mx-auto mb-2 flex h-12 w-12 items-center justify-center rounded-xl bg-rosookh-secondary text-rosookh-primary">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 13v-2a8 8 0 1116 0v2M4 13a2 2 0 012-2h1a1 1 0 011 1v4a1 1 0 01-1 1H6a2 2 0 01-2-2v-2zm16 0a2 2 0 00-2-2h-1a1 1 0 00-1 1v4a1 1 0 001 1h1a2 2 0 002-2v-2z"/></svg>
                </span>
                <span class="block text-sm font-bold text-rosookh-text">استمع</span>
                <span class="block text-xs text-rosookh-textMuted">للشيخ</span>
            </button>
            <button type="button" class="step-indicator p-4 rounded-xl border-2 bg-white border-child-sky/35" data-step="2">
                <span class="mx-auto mb-2 flex h-12 w-12 items-center justify-center rounded-xl bg-rosookh-bgDeep text-child-sky">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25v13m0-13C10.83 5.48 9.25 5 7.5 5S4.17 5.48 3 6.25v13C4.17 18.48 5.75 18 7.5 18s3.33.48 4.5 1.25m0-13C13.17 5.48 14.75 5 16.5 5c1.75 0 3.33.48 4.5 1.25v13C19.83 18.48 18.25 18 16.5 18c-1.75 0-3.33.48-4.5 1.25"/></svg>
                </span>
                <span class="block text-sm font-bold text-rosookh-text">اقرأ</span>
                <span class="block text-xs text-rosookh-textMuted">مع الشيخ</span>
            </button>
            <button type="button" class="step-indicator p-4 rounded-xl border-2 bg-white border-rosookh-primary/25" data-step="3">
                <span class="mx-auto mb-2 flex h-12 w-12 items-center justify-center rounded-xl bg-rosookh-creamSoft text-rosookh-primary">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a5.5 5.5 0 005.5-5.5V6a5.5 5.5 0 00-11 0v7a5.5 5.5 0 005.5 5.5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 12v.5a7 7 0 0014 0V12M12 19.5V22"/></svg>
                </span>
                <span class="block text-sm font-bold text-rosookh-text">سمّع</span>
                <span class="block text-xs text-rosookh-textMuted">لوحدك</span>
            </button>
        </div>

        <div id="step-content" class="card rounded-2xl p-6 min-h-[300px]">
            {{-- 1: استمع --}}
            <div id="step-1" class="step-panel">
                <div class="text-center mb-6">
                    <p class="text-child-sky text-lg mb-4">استمع للآيات بتأنٍّ وتدبّر</p>

                    <div class="bg-rosookh-secondary rounded-2xl p-6">
                        <div class="flex items-center justify-center gap-4 mb-4">
                            <button id="listen-play-btn" class="w-16 h-16 rounded-full bg-rosookh-primary text-white flex items-center justify-center shadow-lg hover:bg-rosookh-primary/90 transition-transform hover:scale-105 active:scale-95" aria-label="تشغيل">
                                <svg class="w-8 h-8 ml-1" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </button>
                            <div class="flex-1 text-right">
                                <p class="font-medium text-rosookh-primary" id="listen-current-surah">{{ $task->surah->name_ar }}</p>
                                <p class="text-sm text-child-sky" id="listen-range">آية {{ $task->ayah_start }} من {{ $task->ayah_end }}</p>
                            </div>
                        </div>
                        <div class="w-full h-3 bg-rosookh-primary/20 rounded-full overflow-hidden">
                            <div id="listen-progress" class="h-full bg-rosookh-secondary rounded-full" style="width: 0%"></div>
                        </div>
                        <div class="flex justify-between text-xs text-child-sky mt-2">
                            <span id="listen-current">0:00</span>
                            <span id="listen-duration">0:00</span>
                        </div>
                    </div>

                    <p class="text-xs text-child-sky mt-4">القارئ: <span id="listen-reciter">{{ $reciterName }}</span></p>

                    @if (! $defaultAudio)
                        <p class="text-sm text-rosookh-primary mt-3">لا يوجد صوت محمّل لهذه الآيات — يمكنك القراءة والتسميع مباشرة.</p>
                    @endif
                </div>

                <div class="flex flex-wrap justify-center gap-3">
                    <button id="listen-repeat" class="btn-kid-secondary">تكرار 3 مرات</button>
                    <button id="listen-next" class="btn-kid-primary">
                        التالي: اقرأ مع الشيخ
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                </div>
            </div>

            {{-- 2: اقرأ --}}
            <div id="step-2" class="step-panel hidden">
                <div class="text-center mb-6">
                    <p class="text-child-sky text-lg mb-4">اقرأ مع الشيخ، تابع بالنظر والنطق</p>
                </div>

                <div class="space-y-3" id="read-ayahs">
                    @foreach ($taskAyahs as $ayah)
                        <div class="read-ayah p-4 bg-rosookh-surface/60 rounded-xl border-2 border-child-sky/20 text-center transition-all">
                            <p class="quran-text-large text-rosookh-text mb-2" dir="rtl">{{ $ayah['text'] }}</p>
                            <div class="flex justify-center gap-2">
                                <button type="button" class="read-play-btn p-2 rounded-full bg-child-sky text-white hover:bg-child-sky/90 transition-colors {{ $ayah['audio'] ? '' : 'opacity-40 cursor-not-allowed' }}"
                                        data-audio="{{ $ayah['audio'] }}" data-number="{{ $ayah['number'] }}" aria-label="استمع للآية {{ $ayah['number'] }}">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                </button>
                                <span class="text-xs text-child-sky self-center">آية {{ $ayah['number'] }}</span>
                            </div>

                            <x-quran.tafsir :entry="$ayahTafsirs[$ayah['id']] ?? null" audience="kids" />
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap justify-center gap-3 mt-6">
                    <button id="read-prev" class="btn-kid-secondary">العودة للاستماع</button>
                    <button id="read-next" class="btn-kid-primary">
                        التالي: سمّع لوحدك
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                </div>
            </div>

            {{-- 3: سمّع --}}
            <div id="step-3" class="step-panel hidden">
                <div class="text-center mb-6">
                    <p class="text-child-sky text-lg mb-2">الآن سمّع الآيات بالميكروفون</p>
                    <p class="text-rosookh-primary text-sm">اضغط المايك واتلُ بصوت واضح — كل كلمة تصيبها تظهر أمامك</p>
                    <p class="text-xs text-rosookh-textMuted mt-2">قيّمت <span id="rated-count">0</span> من {{ $taskAyahs->count() }}</p>
                </div>

                <div id="mic-support" class="hidden mb-4 rounded-xl border-2 border-rosookh-primary/30 bg-rosookh-secondary p-3 text-sm text-rosookh-primary"></div>

                {{-- اختبار الميكروفون: يفصل بين مشكلة الإذن/الجهاز ومشكلة محرك التعرّف --}}
                <div class="mb-4 rounded-xl border-2 border-child-sky/30 bg-white p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm text-rosookh-text">المايك ما يشتغل؟ اختبره أولاً</p>
                        <button id="mic-test" type="button" class="btn btn-secondary btn-sm">اختبار الميكروفون (5 ثوان)</button>
                    </div>
                    <div id="mic-level-wrap" class="hidden mt-3 h-2 w-full overflow-hidden rounded-full bg-rosookh-primary/15">
                        <div id="mic-level" class="h-full w-0 rounded-full bg-rosookh-leaf transition-[width] duration-100"></div>
                    </div>
                    <p id="mic-test-result" class="mt-2 text-xs text-rosookh-textMuted"></p>
                    <pre id="mic-diag" dir="ltr" class="mt-2 hidden max-h-32 overflow-auto rounded-lg bg-rosookh-surface p-2 text-left text-[0.65rem] leading-5 text-rosookh-textMuted"></pre>
                    <button id="mic-diag-copy" type="button" class="mt-2 hidden rounded-lg border border-rosookh-border px-2 py-1 text-[0.65rem] text-rosookh-textMuted">نسخ التشخيص</button>
                </div>

                <div class="bg-rosookh-secondary rounded-2xl p-4 mb-4 text-center">
                    <div class="flex items-center justify-center gap-4">
                        <button id="recite-mic" type="button" class="w-16 h-16 rounded-full bg-rosookh-primary text-white flex items-center justify-center shadow-lg transition-transform hover:scale-105 active:scale-95" aria-label="ابدأ التسميع بالميكروفون">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a5.5 5.5 0 005.5-5.5V6a5.5 5.5 0 00-11 0v7a5.5 5.5 0 005.5 5.5z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M5 12v.5a7 7 0 0014 0V12M12 19.5V22"></path></svg>
                        </button>
                        <div class="text-right">
                            <p class="font-medium text-rosookh-primary" id="mic-state">اضغط المايك للبدء</p>
                            <p class="text-xs text-child-sky">أنا أسمعك وأتحقق من كل كلمة</p>
                        </div>
                    </div>
                    <p id="mic-heard" class="mt-3 text-sm text-rosookh-textMuted min-h-[1.5rem]"></p>
                    <p id="mic-alert" class="hidden mt-2 rounded-xl border border-rosookh-primary/40 bg-rosookh-secondary px-3 py-2 text-sm text-rosookh-primary"></p>
                </div>

                <div class="space-y-3" id="recite-ayahs">
                    @foreach ($taskAyahs as $index => $ayah)
                        <div class="recite-ayah p-4 bg-rosookh-surface/60 rounded-xl border-2 border-rosookh-primary/20 transition-all" data-ayah-id="{{ $ayah['id'] }}" data-index="{{ $index }}">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-medium text-child-sky">آية {{ $ayah['number'] }}</span>
                                <span class="ayah-mic-status text-xs text-rosookh-textMuted">لم تُسمع بعد</span>
                            </div>

                            <div class="recite-words quran-text-large text-rosookh-text text-center p-4 bg-rosookh-secondary rounded-xl cursor-pointer select-none" dir="rtl" data-revealed="false">
                                @foreach (preg_split('/\s+/u', trim($ayah['text'])) as $word)
                                    <span class="mic-word is-hidden">{{ $word }}</span>
                                @endforeach
                            </div>
                            <p class="text-center text-xs text-rosookh-textMuted mt-2">اضغط الآية لكشفها كاملة</p>

                            <div class="flex flex-wrap justify-center gap-2 mt-3">
                                <button type="button" class="recite-play p-2 rounded-xl bg-child-sky text-white hover:bg-child-sky/90 transition-colors {{ $ayah['audio'] ? '' : 'opacity-40 cursor-not-allowed' }}"
                                        data-audio="{{ $ayah['audio'] }}" aria-label="استمع للآية {{ $ayah['number'] }}">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                </button>
                                <button type="button" class="recite-rating p-2 rounded-xl border-2 border-rosookh-leaf/30 text-rosookh-leaf hover:bg-rosookh-leaf/10 transition-all text-sm" data-rating="perfect" data-ayah-id="{{ $ayah['id'] }}">ممتاز</button>
                                <button type="button" class="recite-rating p-2 rounded-xl border-2 border-rosookh-primary/35 text-rosookh-primary hover:bg-rosookh-primary/10 transition-all text-sm" data-rating="good" data-ayah-id="{{ $ayah['id'] }}">جيد</button>
                                <button type="button" class="recite-rating p-2 rounded-xl border-2 border-rosookh-border text-rosookh-textMuted hover:bg-rosookh-surface transition-all text-sm" data-rating="needs_work" data-ayah-id="{{ $ayah['id'] }}">أعيد</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap justify-center gap-3 mt-6">
                    <button id="recite-prev" class="btn-kid-secondary">العودة للقراءة</button>
                    <button id="recite-finish" class="btn-kid-primary" data-url="{{ route('child.task.complete', $task) }}">
                        أنهيت التسميع! 🎉
                    </button>
                </div>
                <p id="finish-error" class="hidden text-center text-sm text-rosookh-primary mt-3"></p>
            </div>
        </div>
    </div>

    {{-- ملخص الإنجاز --}}
    <div id="celebration" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm px-4">
        <div class="card rounded-3xl p-7 text-center max-w-md w-full animate-scale-in max-h-[90vh] overflow-y-auto">
            <div class="text-6xl mb-3">🎉</div>
            <h2 class="text-2xl font-heading text-rosookh-primary mb-1">ممتاز! أنهيت المهمة</h2>
            <p class="text-child-sky text-sm mb-4" id="recap-title">—</p>

            <div class="grid grid-cols-3 gap-2 mb-4 text-center">
                <div class="p-3 rounded-xl bg-rosookh-leaf/10">
                    <p class="text-xl font-bold text-rosookh-leaf" id="recap-perfect">0</p>
                    <p class="text-xs text-rosookh-textMuted">ممتاز</p>
                </div>
                <div class="p-3 rounded-xl bg-rosookh-primary/10">
                    <p class="text-xl font-bold text-rosookh-primary" id="recap-good">0</p>
                    <p class="text-xs text-rosookh-textMuted">جيد</p>
                </div>
                <div class="p-3 rounded-xl bg-rosookh-secondary">
                    <p class="text-xl font-bold text-rosookh-primary" id="recap-review">0</p>
                    <p class="text-xs text-rosookh-textMuted">للمراجعة</p>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-rosookh-secondary mb-4">
                <p class="text-sm text-child-sky">حصلت على</p>
                <p class="text-3xl font-bold text-rosookh-primary"><span id="earned-stars">0</span> ⭐</p>
                <p class="text-xs text-rosookh-textMuted mt-1">
                    مجموع نجومك <span id="total-stars">0</span> · سلسلتك <span id="streak">0</span> يوم ·
                    مستواك <span id="level-name">—</span>
                </p>
                <div class="progress mt-2"><div class="progress-bar" id="level-bar" style="width: 0%"></div></div>
            </div>

            <p id="plan-note" class="text-sm text-rosookh-sage mb-4"></p>

            <div id="plan-complete-box" class="hidden rounded-xl border border-rosookh-primary/25 bg-rosookh-secondary p-4 mb-4">
                <p class="text-3xl mb-1">🌳</p>
                <p class="font-heading text-rosookh-primary">شجرتك كبرت!</p>
                <p class="text-xs text-rosookh-textMuted mt-1 leading-relaxed">
                    أكملت كل خططك — شاهد مراحل شجرتك، واطلب من ولي أمرك رحلة جديدة.
                </p>
            </div>

            <div class="flex flex-col gap-2">
                <a id="next-step-link" href="{{ route('child.dashboard') }}" class="btn-kid-primary">الخطوة التالية</a>
                <a href="{{ route('child.tree.index') }}" id="tree-link" class="btn-kid-primary hidden">شاهد مراحل شجرتك 🌳</a>
                <a href="{{ route('child.dashboard') }}" class="btn-kid-secondary">العودة للرئيسية</a>
                <a href="{{ route('child.rewards.index') }}" class="btn-kid-secondary">مكافآتي</a>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const taskAyahs = @json($taskAyahs);
        const hasAudio = taskAyahs.some(a => a.audio);
        const TREE_URL = @json(route('child.tree.index'));
        const PROGRESS_URL = @json(route('child.progress.index'));
        const total = taskAyahs.length;
        let currentStep = {{ $startStep }};
        const ratings = {};

        const ring = document.getElementById('progress-ring');
        const percentEl = document.getElementById('progress-percent');
        const stepText = document.getElementById('step-text');
        const circumference = 2 * Math.PI * 58;
        ring.style.strokeDasharray = circumference;

        const audio = new Audio();
        audio.preload = 'none';
        let playingIndex = 0;
        let repeatLeft = 0;
        let startedAt = Date.now();
        let listenRecorded = false;
        let readStartedAt = null;

        // حفظ الاستماع/القراءة في تقدّم الطفل حتى قبل التسميع
        async function recordActivity(type, seconds) {
            try {
                await fetch('{{ route('child.task.activity', $task) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ type, duration_seconds: Math.max(0, Math.round(seconds || 0)) }),
                });
            } catch (err) {
                console.error('activity', err);
            }
        }

        const playIcon = '<svg class="w-8 h-8 ml-1" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>';
        const pauseIcon = '<svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M10 5v14M14 5v14"/></svg>';

        const listenBtn = document.getElementById('listen-play-btn');
        const listenProgress = document.getElementById('listen-progress');
        const listenCurrent = document.getElementById('listen-current');
        const listenDuration = document.getElementById('listen-duration');
        const listenRange = document.getElementById('listen-range');

        function fmt(seconds) {
            if (!seconds || isNaN(seconds) || !isFinite(seconds)) return '0:00';
            const m = Math.floor(seconds / 60);
            const s = Math.floor(seconds % 60);
            return `${m}:${s.toString().padStart(2, '0')}`;
        }

        function updateStepUI() {
            document.querySelectorAll('.step-panel').forEach(p => p.classList.add('hidden'));
            document.getElementById(`step-${currentStep}`).classList.remove('hidden');

            document.querySelectorAll('.step-indicator').forEach(i => {
                i.classList.remove('ring-2', 'ring-offset-2', 'ring-rosookh-primary', 'ring-child-sky', 'ring-rosookh-primary');
                i.classList.add('opacity-75');
            });
            const active = document.querySelector(`.step-indicator[data-step="${currentStep}"]`);
            active.classList.remove('opacity-75');
            active.classList.add('ring-2', 'ring-offset-2');
            if (currentStep === 1) active.classList.add('ring-rosookh-primary');
            if (currentStep === 2) active.classList.add('ring-child-sky');
            if (currentStep === 3) active.classList.add('ring-rosookh-primary');

            if (currentStep === 2 && !readStartedAt) readStartedAt = Date.now();

            const percent = (currentStep / 3) * 100;
            ring.style.strokeDashoffset = circumference - (percent / 100) * circumference;
            percentEl.textContent = `${Math.round(percent)}%`;

            const texts = { 1: 'الخطوة 1 من 3: استمع', 2: 'الخطوة 2 من 3: اقرأ', 3: 'الخطوة 3 من 3: سمّع' };
            stepText.textContent = texts[currentStep];

            if (currentStep !== 1) {
                audio.pause();
                listenBtn.innerHTML = playIcon;
            }
        }

        function goStep(step) {
            currentStep = Math.max(1, Math.min(3, step));
            if (currentStep !== 3) stopMic();
            updateStepUI();
        }

        document.querySelectorAll('.step-indicator').forEach(btn => {
            btn.addEventListener('click', () => goStep(Number(btn.dataset.step)));
        });

        // ===== الاستماع المتسلسل =====
        function playAyah(index) {
            if (!hasAudio) return;
            const entry = taskAyahs[index];
            if (!entry || !entry.audio) {
                if (index + 1 < total) playAyah(index + 1);
                return;
            }
            playingIndex = index;
            listenRange.textContent = `آية ${entry.number} من ${taskAyahs[total - 1].number}`;
            audio.src = entry.audio;
            audio.play().then(() => {
                listenBtn.innerHTML = pauseIcon;
            }).catch(err => {
                console.error('audio', err);
                listenRange.textContent = 'تعذّر تشغيل الصوت، جرّب زر التشغيل مرة أخرى';
            });
        }

        listenBtn.addEventListener('click', () => {
            if (!hasAudio) return;
            if (audio.paused) {
                if (!audio.src) { playAyah(0); } else { audio.play().then(() => listenBtn.innerHTML = pauseIcon); }
            } else {
                audio.pause();
                listenBtn.innerHTML = playIcon;
            }
        });

        audio.addEventListener('timeupdate', () => {
            if (audio.duration && isFinite(audio.duration)) {
                listenProgress.style.width = `${(audio.currentTime / audio.duration) * 100}%`;
                listenCurrent.textContent = fmt(audio.currentTime);
                listenDuration.textContent = fmt(audio.duration);
            }
        });

        audio.addEventListener('ended', () => {
            if (repeatLeft > 0) {
                repeatLeft--;
                audio.currentTime = 0;
                audio.play();
                return;
            }
            listenProgress.style.width = '0%';
            if (playingIndex + 1 < total) {
                playAyah(playingIndex + 1);
            } else {
                listenBtn.innerHTML = playIcon;
                listenRange.textContent = `تم سماع الآيات ${taskAyahs[0].number}–${taskAyahs[total - 1].number} ✅`;
                if (!listenRecorded) {
                    listenRecorded = true;
                    recordActivity('listen', (Date.now() - startedAt) / 1000);
                }
            }
        });

        document.getElementById('listen-repeat').addEventListener('click', () => {
            repeatLeft = 3;
            if (audio.src) {
                audio.currentTime = 0;
                audio.play();
            } else {
                playAyah(0);
            }
        });

        document.getElementById('listen-next').addEventListener('click', () => {
            audio.pause();
            goStep(2);
        });

        // ===== استماع لآية واحدة (الزر نفسه يوقف الصوت) =====
        const AYAH_PLAY_ICON = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>';
        const AYAH_STOP_ICON = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12"/></svg>';
        let ayahPlayBtn = null;

        function resetAyahPlayButtons() {
            document.querySelectorAll('.read-play-btn, .recite-play').forEach(btn => {
                if (btn.dataset.audio) btn.innerHTML = AYAH_PLAY_ICON;
                btn.classList.remove('ring-2', 'ring-offset-2', 'ring-rosookh-primary');
            });
            ayahPlayBtn = null;
        }

        audio.addEventListener('ended', resetAyahPlayButtons);
        audio.addEventListener('pause', () => {
            // قد يصل حدث الإيقاف متأخراً بعد بدء آية جديدة — لا نمسح زرها حينها
            if (ayahPlayBtn && audio.paused) resetAyahPlayButtons();
        });

        function playSingleAyah(btn) {
            const url = btn.dataset.audio;
            if (!url) return;

            // الضغط على نفس الآية أثناء تشغيلها يوقفها
            if (ayahPlayBtn === btn && !audio.paused) {
                audio.pause();
                audio.currentTime = 0;
                resetAyahPlayButtons();
                return;
            }

            audio.pause();
            listenBtn.innerHTML = playIcon;
            resetAyahPlayButtons();
            audio.src = url;
            audio.play().then(() => {
                btn.innerHTML = AYAH_STOP_ICON;
                btn.classList.add('ring-2', 'ring-offset-2', 'ring-rosookh-primary');
                ayahPlayBtn = btn;
            }).catch(err => console.error('audio', err));
        }

        document.querySelectorAll('.read-play-btn').forEach(btn => {
            btn.addEventListener('click', () => playSingleAyah(btn));
        });

        document.getElementById('read-prev').addEventListener('click', () => { audio.pause(); goStep(1); });
        document.getElementById('read-next').addEventListener('click', () => {
            audio.pause();
            if (readStartedAt) recordActivity('read', (Date.now() - readStartedAt) / 1000);
            goStep(3);
        });
        document.getElementById('recite-prev').addEventListener('click', () => goStep(2));

        // ===== التسميع =====

        // كشف الآية كاملة بالضغط (يبقى متاحاً كبديل لو لم يعمل المايك)
        document.querySelectorAll('.recite-words').forEach(el => {
            el.addEventListener('click', () => {
                if (el.dataset.revealed !== 'false') return;
                el.dataset.revealed = 'true';
                el.querySelectorAll('.mic-word').forEach(w => w.classList.remove('is-hidden'));
            });
        });

        // استماع لآية واحدة داخل خطوة التسميع (نفس زر التشغيل/الإيقاف)
        document.querySelectorAll('.recite-play').forEach(btn => {
            btn.addEventListener('click', () => playSingleAyah(btn));
        });

        // ===== التسميع الصوتي: مايك + ظهور الآية كلمة كلمة (نفس محرّك رحلة الكبار) =====
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        const DISCONNECTED = ['الم', 'المص', 'المر', 'كهيعص', 'طه', 'طسم', 'طس', 'يس', 'ص', 'حم', 'عسق', 'حمعسق', 'ق', 'ن'];

        const micBtn = document.getElementById('recite-mic');
        const micState = document.getElementById('mic-state');
        const micHeard = document.getElementById('mic-heard');
        const micAlert = document.getElementById('mic-alert');
        const micSupport = document.getElementById('mic-support');

        const boxByIndex = {};
        document.querySelectorAll('.recite-ayah').forEach(box => {
            boxByIndex[Number(box.dataset.index)] = box;
        });

        const words = [];
        const ayahMistakes = {};
        let micPointer = 0;
        let listening = false;
        let recognition = null;
        let micAlertTimer = null;
        let allRecited = false;
        let restartTimer = null;
        let restartFailures = 0;
        let interimConsumed = new Map();
        let lastHeardAt = Date.now();
        // بعض أجهزة أندرويد ما تدعم ar-SA وتقبل ar — نجرّبها مرة واحدة قبل الاستسلام
        let recognitionLang = 'ar-SA';
        let languageRetried = false;

        Object.keys(boxByIndex).forEach(key => {
            const box = boxByIndex[key];
            box.querySelectorAll('.mic-word').forEach(span => {
                const norm = normalizeArabic(span.textContent);
                if (norm && !DISCONNECTED.includes(norm)) {
                    words.push({ span, norm, ayahIndex: Number(key) });
                } else {
                    span.classList.remove('is-hidden');
                    span.classList.add('is-ok');
                }
            });
        });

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

        function acceptWord(entry) {
            entry.span.classList.remove('is-hidden', 'is-bad');
            entry.span.classList.add('is-ok');
        }

        function markMissed(entry) {
            entry.span.classList.remove('is-hidden');
            entry.span.classList.add('is-bad');
        }

        function showMicAlert(message) {
            micAlert.textContent = message;
            micAlert.classList.remove('hidden');
            clearTimeout(micAlertTimer);
            micAlertTimer = setTimeout(() => micAlert.classList.add('hidden'), 4500);
        }

        function finishAyah(ayahIndex) {
            const box = boxByIndex[ayahIndex];
            if (!box || box.dataset.done === 'true') return;
            box.dataset.done = 'true';
            box.classList.remove('border-rosookh-primary/20');
            box.classList.add('border-rosookh-leaf/60');
            box.querySelectorAll('.mic-word').forEach(w => w.classList.remove('is-hidden'));

            const status = box.querySelector('.ayah-mic-status');
            if (status) {
                status.textContent = 'أُتمّت ✅';
                status.classList.remove('text-rosookh-textMuted');
                status.classList.add('text-rosookh-leaf');
            }

            const rating = (ayahMistakes[ayahIndex] || 0) === 0 ? 'perfect' : 'good';
            box.querySelector(`.recite-rating[data-rating="${rating}"]`)?.click();

            const next = boxByIndex[ayahIndex + 1];
            if (next) next.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        // يُرجع عدد الكلمات التي استُهلكت من النص المُلتقط، حتى لا تُقارن مرتين
        //
        // قاعدة الالتقاط: لا نلوّن بالأحمر من نتيجة مؤقتة، ولا نُحرّق بقية الآية
        // بكلمة واحدة قالها المتعرّف بشكل مختلف — نبحث عن الكلمة في الكلمات القادمة
        // ونعتبر ما بينهما فقط هو الفائت.
        function consumeTranscript(text, isFinal = true) {
            if (allRecited) return 0;
            const heardWords = normalizeArabic(text).split(' ').filter(Boolean);
            const lastWord = heardWords[heardWords.length - 1];
            let used = 0;

            const checkBoundary = () => {
                const previous = words[micPointer - 1];
                const nextWord = words[micPointer];

                if (previous && (!nextWord || nextWord.ayahIndex !== previous.ayahIndex)) {
                    finishAyah(previous.ayahIndex);
                }
            };

            for (const word of heardWords) {
                if (micPointer >= words.length) break;
                const current = words[micPointer];
                const next = words[micPointer + 1];

                if (isMatch(word, current.norm)) {
                    used++;
                    acceptWord(current);
                    micPointer++;
                    checkBoundary();
                } else if (next && word === current.norm + next.norm) {
                    // المتعرّف لصق كلمتين معاً
                    used++;
                    acceptWord(current);
                    acceptWord(next);
                    micPointer += 2;
                    checkBoundary();
                } else if (micPointer > 0 && isMatch(word, words[micPointer - 1].norm)) {
                    // تكرار للكلمة السابقة — نتجاهله
                    used++;
                    continue;
                } else if (!isFinal && word === lastWord) {
                    // آخر كلمة في نتيجة مؤقتة قد تكون نصف منطوقة — ننتظر النتيجة النهائية
                    break;
                } else {
                    let ahead = 0;

                    for (let step = 1; step <= 3 && micPointer + step < words.length; step++) {
                        if (isMatch(word, words[micPointer + step].norm)) {
                            ahead = step;
                            break;
                        }
                    }

                    if (ahead > 0) {
                        used++;

                        for (let step = 0; step < ahead; step++) {
                            const skipped = words[micPointer + step];
                            ayahMistakes[skipped.ayahIndex] = (ayahMistakes[skipped.ayahIndex] || 0) + 1;
                            markMissed(skipped);
                        }

                        micPointer += ahead;
                        acceptWord(words[micPointer]);
                        micPointer++;
                        checkBoundary();
                    } else if (!isFinal) {
                        // نتيجة مؤقتة غير مستقرة — لا نحكم عليها
                        used++;
                        continue;
                    } else {
                        // كلمة لم يفهمها المتعرّف: نتجاهلها ونبقي المؤشر مكانه
                        used++;
                        showMicAlert(`سمعنا «${word}» — أعد الكلمة المظللة بالأحمر`);
                    }
                }

                if (micPointer >= words.length) {
                    allRecited = true;
                    stopMic();
                    micState.textContent = 'ما شاء الله! تم تسميع كل الآيات 🎉';
                    micHeard.textContent = 'اضغط «أنهيت التسميع» لحفظ إنجازك';
                    document.getElementById('recite-finish').classList.add('ring-4', 'ring-rosookh-leaf/40');
                    break;
                }
            }

            return used;
        }

        // ===== تشخيص الميكروفون على الجوال =====
        const micDiagBox = document.getElementById('mic-diag');
        const micDiagCopy = document.getElementById('mic-diag-copy');
        const micTestBtn = document.getElementById('mic-test');
        const micTestResult = document.getElementById('mic-test-result');
        const micLevelWrap = document.getElementById('mic-level-wrap');
        const micLevelBar = document.getElementById('mic-level');
        const micDiagLines = [];

        // أسباب معروفة على الجوال: متصفح داخل تطبيق، أو خدمة تعرّف غير متوفرة، أو إذن محظور.
        function micEnvironmentHint() {
            const ua = navigator.userAgent || '';

            if (/FBAN|FBAV|FB_IAB|Instagram|Line\/|WhatsApp|Snapchat|TikTok|MicroMessenger/i.test(ua)) {
                return 'أنت تفتح الصفحة داخل تطبيق (واتساب/فيسبوك/إنستغرام). افتح الرابط في Chrome (أندرويد) أو Safari (آيفون) حتى يعمل المايك.';
            }

            if (!window.isSecureContext) {
                return 'الصفحة لازم تُفتح عبر https حتى يسمح المتصفح بالميكروفون.';
            }

            return '';
        }

        function showDiagnostics(extra) {
            micDiagLines.push(extra);
            micDiagBox.textContent = micDiagLines.join('\n');
            micDiagBox.classList.remove('hidden');
            micDiagCopy.classList.remove('hidden');
        }

        micDiagCopy.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(micDiagBox.textContent);
                micDiagCopy.textContent = 'تم النسخ ✓';
            } catch (error) {
                micDiagCopy.textContent = 'حدّد النص وانسخه يدوياً';
            }
        });

        function withTimeout(promise, ms, message) {
            return Promise.race([
                promise,
                new Promise((resolve, reject) => {
                    setTimeout(() => reject(Object.assign(new Error(message), { name: 'TimeoutError' })), ms);
                }),
            ]);
        }

        function micErrorMessage(error) {
            const name = error?.name || '';

            if (name === 'TimeoutError') {
                return 'المتصفح لسا ينتظر إذن الميكروفون — اضغط «السماح» في النافذة اللي فوق، وبعدين جرّب من جديد.';
            }
            if (name === 'NotAllowedError' || name === 'SecurityError') {
                return 'الميكروفون محظور لهذا الموقع. اضغط أيقونة القفل بجانب العنوان، اختر «السماح» للميكروفون، ثم أعد المحاولة.';
            }
            if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                return 'ما لقينا ميكروفون على هذا الجهاز.';
            }
            if (name === 'NotReadableError' || name === 'TrackStartError') {
                return 'الميكروفون مستخدم من تطبيق آخر (مكالمة مثلاً). سكّر التطبيق الآخر وجرّب من جديد.';
            }

            return 'ما قدرنا نفتح الميكروفون (' + (name || 'سبب غير معروف') + ').';
        }

        // اختبار 5 ثوانٍ بلا محرك التعرّف: يثبت هل الصوت يوصل من المايك أم لا.
        let micTesting = false;

        micTestBtn.addEventListener('click', async () => {
            if (micTesting) return;
            if (!navigator.mediaDevices?.getUserMedia) {
                micTestResult.textContent = 'هذا المتصفح ما يدعم الوصول للميكروفون. افتح الصفحة في Chrome أو Safari.';
                showDiagnostics('getUserMedia: غير متاح');
                return;
            }

            micTesting = true;
            micTestBtn.disabled = true;
            micTestResult.textContent = 'نختبر… اتكلم بصوت عادي 5 ثوان.';

            const request = navigator.mediaDevices.getUserMedia({ audio: true });
            let stream = null;
            let context = null;

            try {
                stream = await withTimeout(request, 20000, 'انتهت مهلة إذن الميكروفون');
                context = new (window.AudioContext || window.webkitAudioContext)();
                await context.resume?.();
            } catch (error) {
                request.then((late) => late.getTracks().forEach((track) => track.stop())).catch(() => {});
                micTestResult.textContent = micErrorMessage(error);
                showDiagnostics(['stage: mic-test', 'name: ' + (error?.name || '-'), 'message: ' + (error?.message || '-')].join('\n'));
                micTesting = false;
                micTestBtn.disabled = false;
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

            micLevelWrap.classList.remove('hidden');

            const tick = () => {
                analyser.getFloatTimeDomainData(samples);
                let sum = 0;
                for (let i = 0; i < samples.length; i++) sum += samples[i] * samples[i];
                const pct = Math.min(100, Math.round(Math.sqrt(sum / samples.length) * 500));
                peak = Math.max(peak, pct);
                micLevelBar.style.width = pct + '%';

                if (Date.now() - startedAt < 5000) {
                    raf = requestAnimationFrame(tick);
                }
            };

            tick();

            setTimeout(async () => {
                cancelAnimationFrame(raf);

                try {
                    source.disconnect();
                    analyser.disconnect();
                } catch (error) {
                    // تم الفصل
                }

                stream.getTracks().forEach((track) => track.stop());
                await context.close?.();

                micLevelBar.style.width = '0%';
                micLevelWrap.classList.add('hidden');
                micTestBtn.disabled = false;
                micTesting = false;

                micTestResult.textContent = peak >= 10
                    ? 'الميكروفون شغال ✓ سمعنا صوتك (مستوى ' + peak + '%). ارجع واضغط زر المايك الكبير وابدأ التسميع.'
                    : 'الميكروفون مفتوح بس ما وصلنا صوت — تأكد أنه مش مكتوم أو اختر مايك ثاني من إعدادات الجهاز.';

                showDiagnostics(['stage: mic-test', 'peak: ' + peak + '%', 'secure: ' + window.isSecureContext, 'ua: ' + navigator.userAgent].join('\n'));
            }, 5100);
        });

        // طلب إذن الميكروفون صراحةً قبل محرك التعرّف: أخطاء الإذن/الجهاز
        // هنا مفهومة، أما محرك التعرّف فيرجع على الجوال أخطاء غامضة أو لا شيء.
        let micPriming = false;

        async function startMic() {
            if (!SR || listening || allRecited || micPriming) return;

            const hint = micEnvironmentHint();
            if (hint) {
                showMicAlert(hint);
                showDiagnostics(['stage: environment', 'ua: ' + navigator.userAgent].join('\n'));
            }

            micPriming = true;
            micAlert.classList.add('hidden');

            if (navigator.mediaDevices?.getUserMedia) {
                try {
                    const stream = await withTimeout(navigator.mediaDevices.getUserMedia({ audio: true }), 15000, 'انتهت مهلة إذن الميكروفون');
                    stream.getTracks().forEach((track) => track.stop());
                } catch (error) {
                    micPriming = false;
                    showMicAlert(micErrorMessage(error));
                    showDiagnostics(['stage: permission', 'name: ' + (error?.name || '-'), 'ua: ' + navigator.userAgent].join('\n'));
                    micState.textContent = 'الميكروفون غير متاح';
                    return;
                }
            }

            micPriming = false;
            if (listening) return;

            listening = true;
            restartFailures = 0;
            bootRecognition();
        }

        // كروم يقطع الجلسة بعد صمت ويعيد تشغيلها؛ نبدأ كل محاولة بمحرّك جديد
        // حتى لا تبقى الواجهة تقول «أنا أسمعك» بينما الالتقاط واقف.
        function bootRecognition() {
            if (!listening || allRecited) return;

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
            engine.lang = recognitionLang;
            engine.continuous = true;
            engine.interimResults = true;
            engine.maxAlternatives = 1;

            engine.onstart = () => {
                if (recognition !== engine) return;

                lastHeardAt = Date.now();
                restartFailures = 0;
                interimConsumed = new Map();

                micState.textContent = 'أنا أسمعك… اتلُ الآية بصوت واضح 🎤';
                micBtn.classList.add('ring-4', 'ring-rosookh-leaf/40');
            };

            engine.onresult = (event) => {
                if (recognition !== engine) return;

                lastHeardAt = Date.now();

                let interim = '';

                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const result = event.results[i];
                    const heard = normalizeArabic(result[0].transcript).split(' ').filter(Boolean);
                    const already = interimConsumed.get(i) || 0;

                    // نطابق على النتائج المؤقتة أيضاً حتى تظهر الكلمة لحظة نطقها
                    if (!allRecited && heard.length > already) {
                        const used = consumeTranscript(heard.slice(already).join(' '), result.isFinal);
                        if (used > 0) interimConsumed.set(i, already + used);
                    }

                    if (result.isFinal) {
                        interimConsumed.delete(i);
                    } else {
                        interim += result[0].transcript + ' ';
                    }
                }

                if (interim.trim() && !allRecited) {
                    micHeard.textContent = 'سمعنا: ' + interim.trim();
                }
            };

            engine.onerror = (event) => {
                if (recognition !== engine) return;
                if (event.error === 'no-speech' || event.error === 'aborted') return;

                if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                    showMicAlert('لم يُسمح بالوصول إلى الميكروفون. اضغط أيقونة القفل في المتصفح واسمح بالمايك (Microphone).');
                    stopMic();
                } else if (event.error === 'audio-capture') {
                    showMicAlert('لم يُعثر على ميكروفون. تأكد أن المايك يعمل وغير مستخدم من تطبيق آخر.');
                    stopMic();
                } else if (event.error === 'language-not-supported') {
                    if (!languageRetried) {
                        // جرّب لغة أعم (ar) بدل ar-SA
                        languageRetried = true;
                        recognitionLang = 'ar';
                        micState.textContent = 'أنا أسمعك…';
                        scheduleRecognitionRestart();

                        return;
                    }

                    showMicAlert('هذا المتصفح/الجهاز لا يدعم التعرف على العربية. استخدم Chrome على أندرويد أو Safari على آيفون.');
                    showDiagnostics(['stage: recognition', 'error: language-not-supported', 'ua: ' + navigator.userAgent].join('\n'));
                    stopMic();
                } else if (event.error === 'network') {
                    showMicAlert('خدمة التعرف على الصوت غير متاحة. تأكد من الإنترنت واستخدم Chrome.');
                    stopMic();
                } else {
                    showMicAlert('تعذّر تشغيل التعرّف على الصوت (' + event.error + ').');
                    showDiagnostics(['stage: recognition', 'error: ' + event.error, 'ua: ' + navigator.userAgent].join('\n'));
                }
            };

            engine.onend = () => {
                if (recognition !== engine) return;

                recognition = null;

                if (!listening || allRecited) return;

                scheduleRecognitionRestart();
            };

            try {
                engine.start();
            } catch (error) {
                scheduleRecognitionRestart();
            }
        }

        function scheduleRecognitionRestart() {
            if (!listening || allRecited) return;

            restartFailures++;

            if (restartFailures > 8) {
                stopMic();
                micState.textContent = 'انقطع الاتصال بالميكروفون — اضغط المايك للبدء من جديد.';

                return;
            }

            clearTimeout(restartTimer);
            restartTimer = setTimeout(bootRecognition, Math.min(1500, 250 * restartFailures));
        }

        // حماية: أحياناً تبقى جلسة الاستماع مفتوحة بدون أي نتيجة — نعيد تشغيلها بدل أن تعلّق.
        setInterval(() => {
            if (!listening || allRecited || !recognition) return;

            if (Date.now() - lastHeardAt > 12000) {
                bootRecognition();
            }
        }, 4000);

        function stopMic() {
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

            micBtn.classList.remove('ring-4', 'ring-rosookh-leaf/40');

            if (!allRecited) {
                micState.textContent = 'اضغط المايك للبدء';
            }
        }

        if (!SR) {
            micSupport.textContent = 'الميكروفون (التعرف على الصوت) غير متاح في هذا المتصفح/الجهاز. على الجوال: استخدم Chrome (Android) مع سماح المايك. على iPhone/iPad: غير مدعوم (استخدم جهاز كمبيوتر). يمكنك الضغط على الآية لكشفها ثم تقييم نفسك.';
            micSupport.classList.remove('hidden');
            micBtn.disabled = true;
            micBtn.classList.add('opacity-40');
            micState.textContent = 'الميكروفون غير متاح في هذا المتصفح';

            if (micEnvironmentHint()) {
                showMicAlert(micEnvironmentHint());
            }

            showDiagnostics(['stage: environment', 'recognition-api: غير متاح', 'secure: ' + window.isSecureContext, 'ua: ' + navigator.userAgent].join('\n'));
        }

        micBtn.addEventListener('click', () => {
            if (listening) {
                stopMic();
                micHeard.textContent = 'توقفنا — اضغط المايك لتكمل من نفس الكلمة.';
                return;
            }

            if (allRecited) {
                micHeard.textContent = 'أتممت كل الآيات — اضغط «أنهيت التسميع».';
                return;
            }

            startMic();
        });

        const ratedCount = document.getElementById('rated-count');

        document.querySelectorAll('.recite-rating').forEach(btn => {
            btn.addEventListener('click', () => {
                const ayahId = btn.dataset.ayahId;
                const rating = btn.dataset.rating;
                ratings[ayahId] = rating;

                document.querySelectorAll(`.recite-rating[data-ayah-id="${ayahId}"]`).forEach(b => {
                    b.classList.remove('ring-2', 'ring-offset-2', 'bg-rosookh-leaf/10', 'bg-rosookh-primary/10', 'bg-rosookh-secondary');
                    b.classList.add('opacity-50');
                });
                btn.classList.remove('opacity-50');
                btn.classList.add('ring-2', 'ring-offset-2');
                if (rating === 'perfect') btn.classList.add('ring-rosookh-leaf', 'bg-rosookh-leaf/10');
                if (rating === 'good') btn.classList.add('ring-rosookh-primary', 'bg-rosookh-primary/10');
                if (rating === 'needs_work') btn.classList.add('ring-rosookh-primary', 'bg-rosookh-secondary');

                ratedCount.textContent = Object.keys(ratings).length;
            });
        });

        const finishBtn = document.getElementById('recite-finish');
        const finishError = document.getElementById('finish-error');
        let saving = false;

        finishBtn.addEventListener('click', async () => {
            if (saving) return;
            stopMic();
            saving = true;
            finishBtn.disabled = true;
            finishBtn.textContent = 'جارٍ الحفظ…';
            finishError.classList.add('hidden');

            try {
                const response = await fetch(finishBtn.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        ratings,
                        duration_seconds: Math.round((Date.now() - startedAt) / 1000),
                    }),
                });

                if (!response.ok) {
                    const payload = await response.json().catch(() => ({}));
                    throw new Error(payload.message || 'تعذّر حفظ النتيجة');
                }

                const data = await response.json();
                showSummary(data);
            } catch (err) {
                finishError.textContent = err.message || 'حدث خطأ، جرّب مرة أخرى.';
                finishError.classList.remove('hidden');
                finishBtn.disabled = false;
                finishBtn.textContent = 'أنهيت التسميع! 🎉';
                saving = false;
            }
        });

        function showSummary(data) {
            const s = data.summary;
            document.getElementById('recap-title').textContent =
                `${s.surah} — الآيات ${s.ayah_start}–${s.ayah_end} · ${s.ayahs} آية في ${s.minutes} دقيقة`;
            document.getElementById('recap-perfect').textContent = s.perfect;
            document.getElementById('recap-good').textContent = s.good;
            document.getElementById('recap-review').textContent = s.needs_work;
            document.getElementById('earned-stars').textContent = data.stars;
            document.getElementById('total-stars').textContent = data.total_stars;
            document.getElementById('streak').textContent = data.streak;
            document.getElementById('level-name').textContent = data.level_name;
            document.getElementById('level-bar').style.width = `${data.level_progress}%`;

            const planNote = document.getElementById('plan-note');
            const nextLink = document.getElementById('next-step-link');
            const treeLink = document.getElementById('tree-link');
            const completeBox = document.getElementById('plan-complete-box');

            completeBox.classList.add('hidden');
            treeLink.classList.add('hidden');

            if (data.plan_completed) {
                planNote.textContent = '🎊 أكملت خطتك كاملة! شجرتك كبرت — أخبر ولي أمرك ليحدث لك خطة جديدة.';
                completeBox.classList.remove('hidden');
                nextLink.href = TREE_URL;
                nextLink.textContent = 'الخطوة التالية: شاهد شجرتك 🌳';
                treeLink.classList.remove('hidden');
            } else if (data.next) {
                planNote.textContent = `أنجزت ${Math.round(data.plan_percent)}٪ من خطتك.`;
                nextLink.href = data.next.url;
                nextLink.textContent = `الخطوة التالية: ${data.next.surah} (${data.next.range})`;
            } else {
                planNote.textContent = 'لا مهام متبقية في هذه الخطة.';
                nextLink.href = PROGRESS_URL;
                nextLink.textContent = 'الخطوة التالية: شاهد تقدّمي';
            }

            document.getElementById('celebration').classList.remove('hidden');
            createConfetti();

            // صوت تحفيزي عند إنجاز المهمة (ولون مختلف لو أكمل الخطة كاملة)
            if (window.KidSounds) {
                window.KidSounds.play('success');
                if (data.plan_completed) {
                    setTimeout(() => window.KidSounds.play('planComplete'), 3200);
                }
            }
        }

        function createConfetti() {
            const container = document.getElementById('celebration');
            const colors = ['#F97316', '#06B6D4', '#EC4899', '#22C55E', '#FBBF24'];
            for (let i = 0; i < 24; i++) {
                const c = document.createElement('div');
                c.className = 'confetti';
                c.style.left = Math.random() * 100 + '%';
                c.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                c.style.animationDuration = (2 + Math.random() * 2) + 's';
                c.style.width = c.style.height = (6 + Math.random() * 8) + 'px';
                container.appendChild(c);
                setTimeout(() => c.remove(), 4000);
            }
        }

        updateStepUI();
    });
    </script>
    @endpush
</x-layouts.child>
