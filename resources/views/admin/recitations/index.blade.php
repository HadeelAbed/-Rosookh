<x-layouts.admin>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-text">التلاوات والقراء</h1>
                <p class="text-rosookh-textMuted">{{ $recitations->count() }} قارئ</p>
            </div>
            <a href="{{ route('admin.recitations.create') }}" class="btn-primary">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                إضافة قارئ
            </a>
        </div>

        <!-- Recitations Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-right text-rosookh-textMuted border-b border-rosookh-border">
                            <th class="px-4 py-3">القارئ</th>
                            <th class="px-4 py-3">الأسلوب</th>
                            <th class="px-4 py-3">الجودة</th>
                            <th class="px-4 py-3">الحالة</th>
                            <th class="px-4 py-3">افتراضي</th>
                            <th class="px-4 py-3">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rosookh-border">
                        @foreach ($recitations as $recitation)
                            <tr class="hover:bg-rosookh-bg/60">
                                <td class="px-4 py-3">
                                    <div>
                                        <p class="font-medium text-rosookh-text">{{ $recitation->name_ar }}</p>
                                        <p class="text-sm text-rosookh-textMuted">{{ $recitation->name }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full
                                        @if($recitation->style === 'mujawwad') badge badge-warning
                                        @elseif($recitation->style === 'teaching') badge badge-info
                                        @else badge badge-success @endif">
                                        {{ $recitation->style === 'mujawwad' ? 'مجود' : ($recitation->style === 'teaching' ? 'تعليمي' : 'مرتل') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-rosookh-text">{{ $recitation->quality }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full
                                        @if($recitation->is_active) badge badge-success
                                        @else badge @endif">
                                        {{ $recitation->is_active ? 'نشط' : 'معطل' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full
                                        @if($recitation->is_default) badge badge-warning
                                        @else badge @endif">
                                        {{ $recitation->is_default ? 'نعم' : 'لا' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.recitations.edit', $recitation) }}" class="p-2 text-rosookh-textMuted hover:text-rosookh-sage hover:bg-rosookh-sage/10 rounded-lg transition-colors" title="تعديل">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </a>
                                        <form method="POST" action="{{ route('admin.recitations.destroy', $recitation) }}" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا القارئ؟')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 text-rosookh-textMuted hover:text-rosookh-blush hover:bg-rosookh-blush/10 rounded-lg transition-colors" title="حذف">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-rosookh-border">
                {{ $recitations->links() }}
            </div>
        </div>
    </div>
</x-layouts.admin>
