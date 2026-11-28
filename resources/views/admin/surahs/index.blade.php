<x-layouts.admin>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-text">السور والآيات</h1>
                <p class="text-rosookh-textMuted">{{ $surahs->count() }} سورة</p>
            </div>
            <a href="{{ route('admin.surahs.create') }}" class="btn-primary">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                إضافة سورة
            </a>
        </div>

        <!-- Surahs Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-right text-rosookh-textMuted border-b border-rosookh-border">
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">الاسم</th>
                            <th class="px-4 py-3">النوع</th>
                            <th class="px-4 py-3">الآيات</th>
                            <th class="px-4 py-3">الصفحات</th>
                            <th class="px-4 py-3">الأجزاء</th>
                            <th class="px-4 py-3">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rosookh-border">
                        @foreach ($surahs as $surah)
                            <tr class="hover:bg-rosookh-bg/60">
                                <td class="px-4 py-3 font-mono font-bold text-rosookh-text">{{ $surah->number }}</td>
                                <td class="px-4 py-3">
                                    <div>
                                        <p class="font-medium text-rosookh-text">{{ $surah->name_ar }}</p>
                                        <p class="text-sm text-rosookh-textMuted">{{ $surah->name_transliteration }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full
                                        @if($surah->revelation_type === 'meccan') badge badge-success
                                        @else badge badge-info @endif">
                                        {{ $surah->revelation_type === 'meccan' ? 'مكية' : 'مدنية' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-rosookh-text">{{ $surah->ayah_count }}</td>
                                <td class="px-4 py-3 text-rosookh-text">{{ $surah->page_start }}–{{ $surah->page_end }}</td>
                                <td class="px-4 py-3 text-rosookh-text">{{ $surah->juz_start }}–{{ $surah->juz_end }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.surahs.edit', $surah) }}" class="p-2 text-rosookh-textMuted hover:text-rosookh-sage hover:bg-rosookh-sage/10 rounded-lg transition-colors" title="تعديل">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </a>
                                        <a href="{{ route('admin.surahs.ayahs', $surah) }}" class="p-2 text-rosookh-textMuted hover:text-rosookh-leaf hover:bg-rosookh-leaf/10 rounded-lg transition-colors" title="الآيات">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-rosookh-border">
                {{ $surahs->links() }}
            </div>
        </div>
    </div>
</x-layouts.admin>
