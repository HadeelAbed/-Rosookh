<div class="rounded-xl border border-rosookh-blush/35 bg-rosookh-blush/10 p-4 text-rosookh-blush {{ $class ?? '' }}" role="alert">
    <div class="flex items-start gap-3">
        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
        </svg>
        <div class="flex-1">
            @if ($title)
                <p class="font-medium">{{ $title }}</p>
            @endif
            <p>{{ $message }}</p>
        </div>
        @if ($action)
            <div class="ml-3">{{ $action }}</div>
        @endif
    </div>
</div>
