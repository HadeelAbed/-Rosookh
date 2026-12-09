<x-layouts.adult>
    @php
        // بطاقات المكتبة تُرسل كبيانات صغيرة ويبنيها المتصفح: الصفحة كانت ٥٠٠ كيلوبايت
        // من التكرار قبل ذلك، والآن تبقى خفيفة على الجوال والتصفية تعمل على كل السور.
        $cards = $surahs->map(fn ($surah) => [
            'number' => $surah->number,
            'name' => $surah->name_ar,
            'translit' => $surah->name_transliteration,
            'meccan' => $surah->revelation_type === 'meccan',
            'ayahs' => $surah->ayah_count,
            'pages' => $surah->getPagesCount(),
            'juzCount' => count($surah->getJuzList()),
            'juz' => $surah->getJuzList(),
            'juzStart' => $surah->juz_start,
            'juzEnd' => $surah->juz_end,
            'pageStart' => $surah->page_start,
            'pageEnd' => $surah->page_end,
            'rukus' => $surah->ruku_count,
            'readUrl' => route('adult.library.surah', $surah),
            'planUrl' => route('adult.plan.create', ['surah' => $surah->number]),
        ])->values();
    @endphp

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-primary">مكتبة القرآن</h1>
                <p class="text-rosookh-textMuted">تصفح السور، الأجزاء، والأحزاب</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('adult.library.saved') }}" class="btn-sm btn-outline whitespace-nowrap">الآيات المحفوظة</a>
                <!-- Search -->
                <div class="relative w-full md:w-64">
                    <input type="text" id="surah-search" class="input pl-10" placeholder="ابحث عن سورة...">
                    <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 text-rosookh-textMuted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <!-- Filter by Juz -->
                <select id="juz-filter" class="input w-auto">
                    <option value="">كل الأجزاء</option>
                    @for ($i = 1; $i <= 30; $i++)
                        <option value="{{ $i }}">الجزء {{ $i }}</option>
                    @endfor
                </select>
            </div>
        </div>

        <!-- Quick Navigation -->
        <div class="card p-4">
            <div class="flex flex-wrap gap-2">
                <button class="btn-sm btn-primary" data-filter="all">الكل ({{ $surahs->count() }})</button>
                @for ($i = 1; $i <= 30; $i++)
                    <button class="btn-sm btn-outline" data-filter="juz" data-juz="{{ $i }}">جزء {{ $i }}</button>
                @endfor
            </div>
        </div>

        <!-- Results summary -->
        <p id="results-count" class="text-sm text-rosookh-textMuted">
            {{ $surahs->count() }} سورة
        </p>

        <!-- Surahs Grid -->
        <div id="surahs-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4"></div>

        <noscript>
            <p class="text-sm text-rosookh-textMuted">شغّل JavaScript في المتصفح لتظهر قائمة السور.</p>
        </noscript>

        <!-- Empty State -->
        <div id="no-results" class="hidden text-center py-12">
            <svg class="w-16 h-16 mx-auto text-rosookh-textMuted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <h3 class="mt-4 text-lg font-medium text-rosookh-text">لا توجد نتائج</h3>
            <p class="text-rosookh-textMuted">جرب تغيير البحث أو الفلتر</p>
        </div>
    </div>

    <script id="library-data" type="application/json">@json($cards)</script>

@push('scripts')
<script src="{{ asset('js/library.js') }}?v={{ @filemtime(public_path('js/library.js')) }}"></script>
@endpush

</x-layouts.adult>
