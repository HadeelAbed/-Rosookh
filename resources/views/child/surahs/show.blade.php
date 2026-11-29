<x-layouts.child>
    @php
        $lessons = is_array($story->lessons) ? $story->lessons : [];
        $keywords = is_array($story->keywords) ? $story->keywords : [];
    @endphp

    <div class="mx-auto max-w-3xl space-y-5">
        <a href="{{ route('child.surahs.index') }}"
           class="inline-flex items-center gap-1 text-sm font-medium text-rosookh-primary hover:underline">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            كل الحكايات
        </a>

        <x-quran.story-player :story="$story" />

        @if ($lessons)
            <div class="card p-5">
                <h2 class="mb-3 font-heading text-lg text-rosookh-text">ماذا تعلّمنا من سورة {{ $surah->name_ar }}؟</h2>
                <ul class="space-y-2">
                    @foreach ($lessons as $lesson)
                        <li class="flex items-start gap-2 text-sm leading-7 text-rosookh-text">
                            <span class="mt-0.5 text-rosookh-leaf">✦</span>
                            <span>{{ $lesson }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($keywords)
            <div class="card p-5">
                <h2 class="mb-3 font-heading text-lg text-rosookh-text">كلمات نحفظها</h2>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($keywords as $keyword)
                        <div class="rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40 px-3 py-2">
                            <p class="text-sm font-semibold text-rosookh-text">{{ $keyword['word'] ?? '' }}</p>
                            <p class="text-xs leading-6 text-rosookh-textMuted">{{ $keyword['meaning'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            @if ($story->source)
                <p class="text-xs text-rosookh-textMuted">المصدر: {{ $story->source }}</p>
            @endif

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('child.surahs.index') }}" class="btn-kid-secondary">حكاية أخرى</a>
                <a href="{{ route('child.dashboard') }}" class="btn-kid-primary">يلا نحفظ</a>
            </div>
        </div>
    </div>
</x-layouts.child>
