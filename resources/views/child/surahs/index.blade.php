<x-layouts.child>
    <div class="space-y-5">
        <div class="card p-6 text-center sm:text-right">
            <span class="eyebrow">حكايات السور</span>
            <h1 class="page-title mt-1">قبل ما نحفظ… نعرف الحكاية</h1>
            <p class="lede mt-1 text-sm">اضغط على أي سورة، وشغّل الحكاية بصوت واضح، مشهد مشهد — وفي الآخر تلاقي الدروس والكلمات.</p>

            @if ($surahs->isNotEmpty())
                <div class="mt-4 flex flex-wrap justify-center gap-2 sm:justify-start">
                    <span class="chip bg-rosookh-bgDeep text-rosookh-primary">{{ $surahs->count() }} حكاية جاهزة</span>
                    <span class="chip bg-rosookh-secondary text-rosookh-primary">{{ $surahs->filter(fn ($s) => $s->story->hasNarration())->count() }} بصوت</span>
                </div>
            @endif
        </div>

        @if ($surahs->isEmpty())
            <div class="card p-8 text-center">
                <p class="text-3xl">🌱</p>
                <p class="mt-3 text-sm text-rosookh-textMuted">الحكايات بتوصل قريباً… ارجع بعد شوي.</p>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($surahs as $surah)
                    @php
                        $story = $surah->story;
                        $image = $story->imageUrl();
                        $scenes = count($story->scenes());
                        $lessons = is_array($story->lessons) ? count($story->lessons) : 0;
                    @endphp

                    <a href="{{ route('child.surahs.show', ['surah' => $surah->number]) }}"
                       class="group flex flex-col overflow-hidden rounded-2xl border border-rosookh-primary/20 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">

                        <div class="relative">
                            @if ($image)
                                <img src="{{ $image }}" alt="رسم توضيحي لحكاية سورة {{ $surah->name_ar }}" loading="lazy"
                                     class="h-36 w-full object-cover transition duration-300 group-hover:scale-[1.03]">
                            @else
                                <div class="flex h-36 w-full items-center justify-center bg-gradient-to-l from-rosookh-secondary via-white to-rosookh-bgDeep">
                                    <span class="font-heading text-2xl text-rosookh-primary">{{ $surah->name_ar }}</span>
                                </div>
                            @endif

                            <span class="absolute right-3 top-3 flex h-8 min-w-8 items-center justify-center rounded-lg bg-white/95 px-2 text-sm font-bold text-rosookh-primary shadow-sm">
                                {{ $surah->number }}
                            </span>

                            @if ($story->hasNarration())
                                <span class="absolute left-3 top-3 flex items-center gap-1 rounded-lg bg-rosookh-primary/95 px-2 py-1 text-[0.65rem] font-bold text-white shadow-sm">
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    بصوت
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-col p-4">
                            <p class="font-heading text-base text-rosookh-text">سورة {{ $surah->name_ar }}</p>
                            <p class="mt-1 flex-1 text-sm leading-6 text-rosookh-textMuted">{{ $story->tagline }}</p>

                            <div class="mt-3 flex items-center justify-between gap-2">
                                <div class="flex flex-wrap gap-1.5 text-[0.65rem] text-rosookh-textMuted">
                                    <span class="rounded-md bg-rosookh-bgDeep/70 px-2 py-0.5">{{ $scenes }} مشاهد</span>
                                    @if ($lessons)
                                        <span class="rounded-md bg-rosookh-secondary px-2 py-0.5">{{ $lessons }} دروس</span>
                                    @endif
                                </div>
                                <span class="flex items-center gap-1 text-xs font-bold text-rosookh-primary">
                                    افتح
                                    <svg class="h-4 w-4 transition-transform group-hover:-translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <p class="text-center text-xs text-rosookh-textMuted">باقي السور نجهّز لها حكايات… تابعنا 🌿</p>
        @endif
    </div>
</x-layouts.child>
