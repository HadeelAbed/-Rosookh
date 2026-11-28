<x-layouts.parent>
    @php
        $sessions = $child->sessions()->with('plan')->latest('started_at')->paginate(20);
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex items-center gap-4">
            <a href="{{ route('parent.child.show', $child) }}" class="p-2 text-rosookh-textMuted hover:text-parent-purple transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div>
                <h1 class="text-2xl font-heading text-rosookh-primary">جلسات {{ $child->childProfile?->nickname ?? $child->name }}</h1>
                <p class="text-rosookh-textMuted">{{ $sessions->total() }} جلسة</p>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="divide-y divide-rosookh-border">
                @forelse ($sessions as $session)
                    <div class="px-6 py-4 flex items-center justify-between gap-4">
                        <div>
                            <p class="font-medium text-rosookh-text">
                                {{ ['memorize' => 'حفظ', 'recite' => 'تسميع', 'review' => 'مراجعة', 'listen' => 'استماع'][$session->type] ?? $session->type }}
                                — {{ $session->plan?->name ?? 'جلسة حرة' }}
                            </p>
                            <p class="text-sm text-rosookh-textMuted">
                                {{ $session->started_at?->format('Y/m/d H:i') }} • {{ $session->ayahs_count }} آية • {{ $session->getDurationFormatted() }}
                            </p>
                        </div>
                        <span class="px-2 py-1 text-xs font-medium rounded-full
                            @if($session->status === 'completed') badge badge-success
                            @elseif($session->status === 'in_progress') badge badge-info
                            @else badge @endif">
                            {{ $session->status === 'completed' ? 'مكتملة' : ($session->status === 'in_progress' ? 'جارية' : 'متروكة') }}
                        </span>
                    </div>
                @empty
                    <div class="p-12 text-center text-rosookh-textMuted">لا توجد جلسات بعد</div>
                @endforelse
            </div>
            <div class="px-4 py-3 border-t border-rosookh-border">
                {{ $sessions->links() }}
            </div>
        </div>
    </div>
</x-layouts.parent>
