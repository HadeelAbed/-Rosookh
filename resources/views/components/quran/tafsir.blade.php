@props([
    'entry' => null,
    'audience' => 'adult',
])

@php
    $isKids = $audience === 'kids';
    $isFallback = $isKids && $entry && ! $entry->isKids();
    $image = $entry?->imageUrl();
@endphp

@if ($entry)
    <details class="group mt-3 overflow-hidden rounded-xl border {{ $isKids ? 'border-child-sky/30 bg-child-sky/5' : 'border-rosookh-border bg-rosookh-bgDeep/40' }}">
        <summary class="flex cursor-pointer select-none items-center justify-between gap-2 px-4 py-2 text-sm font-medium {{ $isKids ? 'text-rosookh-primary' : 'text-rosookh-primary' }}">
            <span class="flex items-center gap-2">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
                {{ $isKids ? 'معنى الآية' : 'التفسير' }}
            </span>
            <svg class="h-4 w-4 shrink-0 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
            </svg>
        </summary>

        <div class="px-4 pb-3 pt-1">
            @if ($image)
                <img src="{{ $image }}" alt="رسم توضيحي لمعنى الآية" loading="lazy"
                     class="mx-auto mb-3 max-h-72 w-auto rounded-xl border border-rosookh-border/60">
            @endif

            <p class="whitespace-pre-line text-sm leading-relaxed {{ $isKids ? 'text-rosookh-text' : 'text-rosookh-text/90' }}">
                {{ $entry->text }}
            </p>

            <p class="mt-2 text-xs {{ $isKids ? 'text-child-sky' : 'text-rosookh-textMuted' }}">
                @if ($entry->source)
                    المصدر: {{ $entry->source }}
                @endif
                @if ($isFallback)
                    {{ $entry->source ? ' · ' : '' }}تفسير مبسّط للأطفال برسومات قادم قريباً
                @endif
            </p>
        </div>
    </details>
@endif
