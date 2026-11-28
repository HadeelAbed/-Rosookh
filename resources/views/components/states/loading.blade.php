<div class="flex items-center justify-center py-12 {{ $class }}">
    <div class="relative w-12 h-12">
        <svg class="w-full h-full text-rosookh-primary" viewBox="0 0 50 50">
            <circle cx="25" cy="25" r="20" fill="none" stroke="currentColor" stroke-width="4" stroke-dasharray="90,150" stroke-linecap="round">
                <animateTransform attributeName="transform" type="rotate" from="0 25 25" to="360 25 25" dur="1.5s" repeatCount="indefinite"/>
            </circle>
        </svg>
        <div class="absolute inset-0 flex items-center justify-center text-sm font-medium text-rosookh-textMuted">
            {{ $slot ?? 'جاري التحميل...' }}
        </div>
    </div>
</div>
