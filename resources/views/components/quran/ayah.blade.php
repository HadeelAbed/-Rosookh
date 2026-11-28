@props(['ayah', 'script' => 'uthmani', 'showNumber' => true, 'showAudio' => true, 'reciter' => null, 'clickable' => false, 'dataAttributes' => []])

@php
    $reciter = $reciter ?? config('quran.default.reciter');
    $text = $ayah->getDisplayText($script);
    $dataAttrs = '';
    foreach ($dataAttributes as $key => $value) {
        $dataAttrs .= " data-{$key}=\"{$value}\"";
    }
@endphp

<article class="ayah-component p-4 hover:bg-rosookh-secondary/30 transition-colors relative {{ $clickable ? 'cursor-pointer' : '' }}"{{ $dataAttrs }}>
    @if ($ayah->sajdah)
        <div class="absolute -top-2 -left-2 w-6 h-6 bg-rosookh-leaf text-rosookh-ink text-xs rounded-full flex items-center justify-center" title="سجدة">۩</div>
    @endif

    <div class="flex flex-col md:flex-row md:items-start gap-4">
        @if ($showNumber)
            <div class="flex-shrink-0 w-12 text-center">
                <span class="ayah-number block text-rosookh-textMuted font-mono">
                    {{ $ayah->number_in_surah }}
                </span>
            </div>
        @endif

        <div class="flex-1 min-w-0">
            <p class="quran-text text-right leading-loose" dir="rtl">{{ $text }}</p>
        </div>

        @if ($showAudio)
            <div class="flex flex-col gap-1 md:flex-row md:items-center">
                <button class="ayah-audio-btn p-2 rounded-full bg-rosookh-secondary/50 hover:bg-rosookh-primary hover:text-rosookh-ink transition-colors text-rosookh-text"
                        data-ayah-id="{{ $ayah->id }}"
                        data-reciter="{{ $reciter }}"
                        aria-label="تشغيل الآية">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5zm14 14H5V7h14v12z"></path></svg>
                </button>
                <button class="ayah-copy-btn p-2 rounded-full bg-rosookh-secondary/50 hover:bg-rosookh-sage/12 hover:text-rosookh-sage transition-colors text-rosookh-text"
                        data-ayah-text="{{ $text }}"
                        aria-label="نسخ الآية">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                </button>
            </div>
        @endif
    </div>
</article>
