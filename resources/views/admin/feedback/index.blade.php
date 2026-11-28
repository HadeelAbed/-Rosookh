<x-layouts.admin>
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-text">آراء المستخدمين</h1>
                <p class="text-rosookh-textMuted">الملاحظات الواردة من زر «رأيك يهمنا» — {{ $unreadCount }} جديدة</p>
            </div>

            <div class="flex flex-wrap gap-2 text-sm">
                @php
                    $filters = [
                        ['status' => null, 'type' => null, 'label' => 'الكل'],
                        ['status' => 'new', 'type' => null, 'label' => 'الجديدة'],
                        ['status' => 'read', 'type' => null, 'label' => 'المقروءة'],
                    ];
                @endphp
                @foreach ($filters as $filter)
                    <a href="{{ route('admin.feedback.index', array_filter(['status' => $filter['status'], 'type' => $type])) }}"
                       class="chip {{ $status === $filter['status'] ? 'ring-1 ring-rosookh-primary/50' : '' }}">{{ $filter['label'] }}</a>
                @endforeach
                @foreach (\App\Models\Feedback::TYPES as $value => $label)
                    <a href="{{ route('admin.feedback.index', ['type' => $value]) }}"
                       class="chip {{ $type === $value ? 'ring-1 ring-rosookh-primary/50' : '' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>

        @if ($feedback->isEmpty())
            <div class="card p-12 text-center">
                <p class="text-3xl mb-2">💬</p>
                <h2 class="font-heading text-lg text-rosookh-text">لا توجد ملاحظات بعد</h2>
                <p class="text-rosookh-textMuted mt-1">عندما يشارك المستخدمون آراءهم ستظهر هنا.</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($feedback as $item)
                    <article class="card p-5 {{ $item->status === 'new' ? 'border-rosookh-primary/40' : '' }}">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 text-xs font-medium rounded-full
                                    {{ $item->type === 'problem' ? 'bg-rosookh-blush/15 text-rosookh-blush' : ($item->type === 'praise' ? 'bg-rosookh-leaf/15 text-rosookh-leaf' : 'bg-rosookh-primary/15 text-rosookh-primary') }}">
                                    {{ $item->type_label }}
                                </span>
                                @if ($item->status === 'new')
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-rosookh-primary/15 text-rosookh-primary">جديدة</span>
                                @endif
                                <span class="text-sm text-rosookh-text">{{ $item->name ?? 'زائر' }}</span>
                                @if ($item->email)
                                    <a href="mailto:{{ $item->email }}" dir="ltr" class="text-xs text-rosookh-textMuted hover:text-rosookh-primary">{{ $item->email }}</a>
                                @endif
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-xs text-rosookh-textMuted">{{ $item->created_at->translatedFormat('j F Y — H:i') }}</span>
                                <form method="POST" action="{{ route('admin.feedback.update', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $item->status === 'new' ? 'read' : 'new' }}">
                                    <button type="submit" class="btn-sm btn-outline">
                                        {{ $item->status === 'new' ? 'تمييز كمقروءة' : 'إرجاع كجديدة' }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        <p class="text-rosookh-text whitespace-pre-line leading-relaxed">{{ $item->message }}</p>

                        @if ($item->page_url)
                            <p class="mt-3 text-xs text-rosookh-textMuted break-all" dir="ltr">{{ $item->page_url }}</p>
                        @endif
                    </article>
                @endforeach
            </div>

            <div>{{ $feedback->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
