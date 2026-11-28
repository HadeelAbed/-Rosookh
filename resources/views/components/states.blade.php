<!-- Loading State -->
@component('components.states.loading', ['class' => $class ?? ''])
@endslot

<!-- Empty State -->
@component('components.states.empty', ['icon' => $icon ?? '', 'title' => $title ?? '', 'description' => $description ?? '', 'action' => $action ?? null])
@endslot

<!-- Error State -->
@component('components.states.error', ['message' => $message ?? '', 'action' => $action ?? null])
@endslot

<!-- Success State -->
@component('components.states.success', ['message' => $message ?? '', 'action' => $action ?? null])
@endslot
