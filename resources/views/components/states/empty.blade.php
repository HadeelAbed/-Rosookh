<div class="empty-state {{ $class ?? '' }}">
    @if ($icon)
        <span class="empty-state-icon">{{ $icon }}</span>
    @endif
    @if ($title)
        <h3 class="empty-state-title">{{ $title }}</h3>
    @endif
    @if ($description)
        <p class="empty-state-description">{{ $description }}</p>
    @endif
    @if ($action)
        {{ $action }}
    @endif
</div>
