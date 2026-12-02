@props([
    'story' => null,
    'open' => false,
])

@if ($story)
    @php
        $image = $story->imageUrl();
        // المشاهد أطول من الصور، فالصور تُعاد؛ نعرضها مرة واحدة في المعرض
        $gallery = array_values(array_unique($story->sceneImages()));
        $lessons = is_array($story->lessons) ? $story->lessons : [];
        $keywords = is_array($story->keywords) ? $story->keywords : [];
    @endphp

    <details @if ($open) open @endif
             class="group overflow-hidden rounded-2xl border border-rosookh-primary/25 bg-gradient-to-bl from-rosookh-secondary/70 via-white to-rosookh-bgDeep/70">
        <summary class="flex list-none cursor-pointer select-none items-center gap-3 p-5">
            <span class="pastel-icon-tile shrink-0">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.9 4.4L18.5 9l-4.6 1.6L12 15l-1.9-4.4L5.5 9l4.6-1.6L12 3zM18 15l.9 2.1L21 18l-2.1.9L18 21l-.9-2.1L15 18l2.1-.9L18 15z"/>
                </svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-[0.7rem] font-bold tracking-widest text-rosookh-primary">حكاية السورة</span>
                <span class="mt-0.5 block font-heading text-base text-rosookh-text sm:text-lg">
                    {{ $story->tagline ?: 'اعرف قصة '.$story->surah->name_ar }}
                </span>
            </span>
            <svg class="h-5 w-5 shrink-0 text-rosookh-primary transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
            </svg>
        </summary>

        <div class="px-5 pb-5">
            @if ($gallery)
                <div class="-mx-1 mb-4 flex snap-x gap-2 overflow-x-auto px-1 pb-1">
                    @foreach ($gallery as $sceneImage)
                        <img src="{{ $sceneImage }}" alt="رسم توضيحي من حكاية {{ $story->surah->name_ar }}" loading="lazy"
                             class="h-28 w-40 shrink-0 snap-start rounded-xl border border-white/70 object-cover shadow-sm sm:h-32 sm:w-48">
                    @endforeach
                </div>
            @elseif ($image)
                <img src="{{ $image }}" alt="رسم توضيحي لحكاية {{ $story->surah->name_ar }}" loading="lazy"
                     class="mx-auto mb-4 max-h-60 w-auto max-w-full rounded-xl border border-white/70 shadow-sm">
            @endif

            <p class="whitespace-pre-line text-sm leading-8 text-rosookh-text">{{ $story->story }}</p>

            @if ($lessons)
                <div class="mt-4 rounded-xl bg-white/70 p-4">
                    <p class="mb-2 text-xs font-bold text-rosookh-primary">ماذا تعلّمنا؟</p>
                    <ul class="space-y-1.5">
                        @foreach ($lessons as $lesson)
                            <li class="flex items-start gap-2 text-sm text-rosookh-text">
                                <span class="text-rosookh-leaf">✦</span>
                                <span>{{ $lesson }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($keywords)
                <div class="mt-3">
                    <p class="mb-2 text-xs font-bold text-rosookh-primary">كلمات نحفظها</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($keywords as $keyword)
                            <div class="rounded-lg border border-rosookh-border bg-white/70 px-3 py-2">
                                <p class="text-sm font-semibold text-rosookh-text">{{ $keyword['word'] ?? '' }}</p>
                                <p class="text-xs text-rosookh-textMuted">{{ $keyword['meaning'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($story->source)
                <p class="mt-3 text-xs text-rosookh-textMuted">المصدر: {{ $story->source }}</p>
            @endif
        </div>
    </details>
@endif
