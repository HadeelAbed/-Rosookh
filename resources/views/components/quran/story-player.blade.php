@props([
    'story' => null,
])

@if ($story)
    @php
        $scenes = $story->scenes();
        $image = $story->imageUrl();
        $hasSceneImages = $story->hasSceneImages();
        $hasAudio = $story->hasNarration();
        $count = count($scenes);
    @endphp

    @if ($count)
        <div class="story-player overflow-hidden rounded-3xl border border-rosookh-primary/20 bg-white shadow-sm"
             data-story-player
             data-scenes="{{ json_encode($scenes, JSON_UNESCAPED_UNICODE) }}">

            {{-- صورة لكل مشهد، تتغيّر مع تقدّم الحكاية --}}
            @if ($hasSceneImages)
                <div class="relative overflow-hidden">
                    {{-- صورة واحدة لكل مشهد: تتبدّل مع المشهد، وتتحرك بحركة بطيئة خفيفة --}}
                    @foreach ($scenes as $index => $scene)
                        @php $sceneImage = $scene['image'] ?? $image; @endphp
                        @if ($sceneImage)
                            <img data-story-image data-scene-index="{{ $index }}"
                                 src="{{ $sceneImage }}"
                                 alt="رسم توضيحي للمشهد {{ $index + 1 }} من حكاية سورة {{ $story->surah->name_ar }}"
                                 loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                 class="story-frame aspect-[1392/752] w-full object-cover {{ $index % 2 ? 'story-frame-b' : 'story-frame-a' }} {{ $index === 0 ? 'is-active' : 'hidden' }}">
                        @endif
                    @endforeach
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-white/85 via-white/5 to-transparent"></div>
                    <span class="chip absolute right-4 top-4 bg-white/90 text-rosookh-primary shadow-sm">
                        حكاية سورة {{ $story->surah->name_ar }}
                    </span>
                </div>
            @elseif ($image)
                <div class="relative">
                    <img src="{{ $image }}" alt="رسم توضيحي لحكاية سورة {{ $story->surah->name_ar }}"
                         class="aspect-video w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-white/90 via-white/10 to-transparent"></div>
                    <span class="chip absolute right-4 top-4 bg-white/90 text-rosookh-primary shadow-sm">
                        حكاية سورة {{ $story->surah->name_ar }}
                    </span>
                </div>
            @else
                <div class="relative flex h-44 items-center justify-center bg-gradient-to-l from-rosookh-secondary via-white to-rosookh-bgDeep">
                    <div class="text-center">
                        <p class="text-xs font-bold tracking-widest text-rosookh-primary">حكاية سورة</p>
                        <p class="font-heading text-3xl text-rosookh-text">{{ $story->surah->name_ar }}</p>
                    </div>
                </div>
            @endif

            <div class="space-y-5 p-5 sm:p-7">
                @if ($story->tagline)
                    <p class="-mt-1 text-center font-heading text-lg text-rosookh-text">{{ $story->tagline }}</p>
                @endif

                {{-- المشهد --}}
                {{-- بلا سرد صوتي لا توجد أزرار تنقّل، فنعرض كل المشاهد معاً لتبقى الحكاية كاملة --}}
                <div class="rounded-2xl bg-rosookh-secondary/60 px-4 py-6 sm:px-6 {{ $hasAudio ? '' : 'space-y-4' }}">
                    @foreach ($scenes as $index => $scene)
                        <p data-story-scene
                           class="story-scene text-center text-lg leading-9 text-rosookh-text {{ ($index === 0 || ! $hasAudio) ? 'is-active' : 'hidden' }}">
                            {{ $scene['text'] }}
                        </p>
                    @endforeach
                </div>

                @if ($hasAudio)
                    <div class="flex flex-col items-center gap-4">
                        <div class="flex items-center justify-center gap-4">
                            <button type="button" data-story-prev
                                    class="flex h-11 w-11 items-center justify-center rounded-full border-2 border-rosookh-border text-rosookh-primary transition hover:bg-rosookh-bgDeep disabled:opacity-40"
                                    aria-label="المشهد السابق">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </button>

                            <button type="button" data-story-toggle
                                    class="flex h-16 w-16 items-center justify-center rounded-full bg-rosookh-primary text-white shadow-lg transition active:scale-95"
                                    aria-label="شغّلي الحكاية">
                                <svg data-icon-play class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                <svg data-icon-pause class="hidden h-7 w-7" fill="currentColor" viewBox="0 0 24 24"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                            </button>

                            <button type="button" data-story-next
                                    class="flex h-11 w-11 items-center justify-center rounded-full border-2 border-rosookh-border text-rosookh-primary transition hover:bg-rosookh-bgDeep disabled:opacity-40"
                                    aria-label="المشهد التالي">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                        </div>

                        <div class="w-full max-w-sm">
                            <div class="h-2 overflow-hidden rounded-full bg-rosookh-bgDeep">
                                <div data-story-progress class="h-full w-0 rounded-full bg-rosookh-primary transition-all duration-300"></div>
                            </div>
                            <p class="mt-2 text-center text-xs text-rosookh-textMuted">
                                المشهد <span data-story-current>1</span> من {{ $count }}
                            </p>
                        </div>
                    </div>

                    @once
                        @push('scripts')
                            <style>
                                /* حركة «فيديو»: تقريب وبان بطيء للصورة، وصعود خفيف للنص */
                                @keyframes story-pan-a {
                                    from { transform: scale(1); }
                                    to { transform: scale(1.07); }
                                }
                                @keyframes story-pan-b {
                                    from { transform: scale(1.07); }
                                    to { transform: scale(1); }
                                }
                                @keyframes story-text-in {
                                    from { opacity: 0; transform: translateY(14px); }
                                    to { opacity: 1; transform: translateY(0); }
                                }
                                .story-frame.is-active.story-frame-a { animation: story-pan-a 20s ease-out forwards; }
                                .story-frame.is-active.story-frame-b { animation: story-pan-b 20s ease-out forwards; }
                                .story-scene.is-active { animation: story-text-in 0.65s ease-out both; }
                                @media (prefers-reduced-motion: reduce) {
                                    .story-frame.is-active, .story-scene.is-active { animation: none; }
                                }
                            </style>
                            <script>
                                document.querySelectorAll('[data-story-player]').forEach((player) => {
                                    const scenes = JSON.parse(player.dataset.scenes || '[]');
                                    if (!scenes.length) return;

                                    const nodes = [...player.querySelectorAll('[data-story-scene]')];
                                    const images = [...player.querySelectorAll('[data-story-image]')];
                                    const toggle = player.querySelector('[data-story-toggle]');
                                    const iconPlay = player.querySelector('[data-icon-play]');
                                    const iconPause = player.querySelector('[data-icon-pause]');
                                    const prev = player.querySelector('[data-story-prev]');
                                    const next = player.querySelector('[data-story-next]');
                                    const progress = player.querySelector('[data-story-progress]');
                                    const current = player.querySelector('[data-story-current]');

                                    let index = 0;
                                    let audio = null;
                                    let playing = false;

                                    function replay(node, className) {
                                        node.classList.remove(className);
                                        void node.offsetWidth; // إعادة تشغيل الحركة من البداية
                                        node.classList.add(className);
                                    }

                                    function render() {
                                        nodes.forEach((node, i) => {
                                            const active = i === index;
                                            node.classList.toggle('hidden', !active);
                                            if (active) {
                                                replay(node, 'is-active');
                                            }
                                        });
                                        images.forEach((img) => {
                                            const active = Number(img.dataset.sceneIndex) === index;
                                            img.classList.toggle('hidden', !active);
                                            if (active) {
                                                replay(img, 'is-active');
                                            } else {
                                                img.classList.remove('is-active');
                                            }
                                        });
                                        current.textContent = index + 1;
                                        progress.style.width = (((index + 1) / scenes.length) * 100) + '%';
                                        prev.disabled = index === 0;
                                        next.disabled = index === scenes.length - 1;
                                    }

                                    function setPlaying(state) {
                                        playing = state;
                                        iconPlay.classList.toggle('hidden', state);
                                        iconPause.classList.toggle('hidden', !state);
                                        toggle.setAttribute('aria-label', state ? 'أوقفي الحكاية' : 'شغّلي الحكاية');
                                    }

                                    function stop() {
                                        if (audio) {
                                            audio.pause();
                                            audio = null;
                                        }
                                        setPlaying(false);
                                    }

                                    function play(indexToPlay) {
                                        const source = scenes[indexToPlay] && scenes[indexToPlay].audio;

                                        stop();
                                        index = indexToPlay;

                                        // إنشاء الصوت والتشغيل أولاً (قبل أي تعديل DOM) —
                                        // ضروري لعمل الصوت على المتصفحات المحمولة (iOS/Android)
                                        // التي تتطلب تشغيلاً متزامناً ضمن إيماءة المستخدم.
                                        if (source) {
                                            // لا نترك أصوات التحفيز للطفل تشتغل فوق السرد
                                            window.KidSounds?.pause?.();
                                            audio = new Audio(source);
                                            audio.setAttribute('playsinline', '');
                                            audio.setAttribute('webkit-playsinline', '');
                                            audio.preload = 'auto';
                                            audio.addEventListener('ended', () => {
                                                if (index < scenes.length - 1) {
                                                    play(index + 1);
                                                } else {
                                                    stop();
                                                }
                                            });
                                            audio.addEventListener('error', (e) => {
                                                console.error('audio error', e);
                                                stop();
                                            });
                                            const p = audio.play();
                                            if (p && typeof p.catch === 'function') {
                                                p.catch((err) => {
                                                    console.error('audio play() rejected:', err);
                                                    setPlaying(false);
                                                });
                                            }
                                        }

                                        render();
                                        setPlaying(!!source);
                                    }

                                    toggle.addEventListener('click', () => {
                                        if (playing) {
                                            stop();
                                        } else {
                                            play(index);
                                        }
                                    });

                                    prev.addEventListener('click', () => {
                                        if (index > 0) {
                                            playing ? play(index - 1) : (index--, render());
                                        }
                                    });

                                    next.addEventListener('click', () => {
                                        if (index < scenes.length - 1) {
                                            playing ? play(index + 1) : (index++, render());
                                        }
                                    });

                                    render();
                                });
                            </script>
                        @endpush
                    @endonce
                @else
                    <div class="rounded-xl border border-dashed border-rosookh-border px-4 py-3 text-center text-xs text-rosookh-textMuted">
                        السرد الصوتي لهذه الحكاية قيد التسجيل — تقدر تقرأها الآن، والصوت بيوصل قريباً.
                    </div>
                @endif
            </div>
        </div>
    @endif
@endif
