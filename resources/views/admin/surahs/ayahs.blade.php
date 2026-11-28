<x-layouts.admin>
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-text">آيات سورة {{ $surah->name_ar }}</h1>
                <p class="text-rosookh-textMuted">{{ $ayahs->total() }} آية</p>
            </div>
            <a href="{{ route('admin.surahs.index') }}" class="btn-outline">العودة للسور</a>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-right text-rosookh-textMuted border-b border-rosookh-border">
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">النص</th>
                            <th class="px-4 py-3">الصفحة</th>
                            <th class="px-4 py-3">الجزء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rosookh-border">
                        @foreach ($ayahs as $ayah)
                            <tr class="hover:bg-rosookh-bg/60">
                                <td class="px-4 py-3 text-sm text-rosookh-textMuted">{{ $ayah->number_in_surah }}</td>
                                <td class="px-4 py-3 text-right font-quran text-lg text-rosookh-text">{{ $ayah->text_uthmani }}</td>
                                <td class="px-4 py-3 text-sm text-rosookh-textMuted">{{ $ayah->page_number }}</td>
                                <td class="px-4 py-3 text-sm text-rosookh-textMuted">{{ $ayah->juz_number }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-rosookh-border">
                {{ $ayahs->links() }}
            </div>
        </div>
    </div>
</x-layouts.admin>
