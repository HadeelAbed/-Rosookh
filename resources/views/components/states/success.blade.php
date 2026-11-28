<div class="rounded-xl border border-rosookh-leaf/30 bg-rosookh-leaf/10 p-4 text-rosookh-leaf {{ $class ?? '' }}" role="status">
    <div class="flex items-start gap-3">
        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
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
