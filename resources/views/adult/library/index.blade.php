<x-layouts.adult>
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
        <div id="surahs-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach ($surahs as $surah)
                <article class="surah-card card border border-rosookh-border overflow-hidden transition-shadow group"
                         data-surah="{{ $surah->number }}"
                         data-juz-start="{{ $surah->juz_start }}"
                         data-juz-end="{{ $surah->juz_end }}"
                         data-pages="{{ $surah->page_start }}-{{ $surah->page_end }}">
                    <div class="p-4">
                        <!-- Surah Header -->
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-lg bg-rosookh-primary/10 flex items-center justify-center text-rosookh-primary font-heading font-bold text-lg">
                                    {{ $surah->number }}
                                </span>
                                <div>
                                    <h3 class="font-heading text-lg text-rosookh-text">{{ $surah->name_ar }}</h3>
                                    <p class="surah-translit text-xs text-rosookh-textMuted">{{ $surah->name_transliteration }}</p>
                                </div>
                            </div>
                            <span class="px-2 py-1 text-xs font-medium rounded-full
                                @if($surah->revelation_type === 'meccan') badge badge-success
                                @else badge badge-info @endif">
                                {{ $surah->revelation_type === 'meccan' ? 'مكية' : 'مدنية' }}
                            </span>
                        </div>

                        <!-- Stats -->
                        <div class="grid grid-cols-4 gap-2 text-center mb-3 p-3 bg-rosookh-secondary/50 rounded-button">
                            <div>
                                <p class="text-xl font-bold text-rosookh-primary">{{ $surah->ayah_count }}</p>
                                <p class="text-xs text-rosookh-textMuted">آية</p>
                            </div>
                            <div>
                                <p class="text-xl font-bold text-rosookh-sage">{{ $surah->getPagesCount() }}</p>
                                <p class="text-xs text-rosookh-textMuted">صفحة</p>
                            </div>
                            <div>
                                <p class="text-xl font-bold text-rosookh-primary">{{ count($surah->getJuzList()) }}</p>
                                <p class="text-xs text-rosookh-textMuted">جزء</p>
                            </div>
                            <div>
                                <p class="text-xl font-bold text-rosookh-blush">{{ $surah->ruku_count }}</p>
                                <p class="text-xs text-rosookh-textMuted">ركوع</p>
                            </div>
                        </div>

                        <!-- Juz/Pages Info -->
                        <div class="flex flex-wrap gap-1 mb-3">
                            @foreach ($surah->getJuzList() as $juz)
                                <span class="px-2 py-0.5 text-xs bg-rosookh-primary/10 text-rosookh-primary rounded">جزء {{ $juz }}</span>
                            @endforeach
                        </div>

                        <!-- Actions -->
                        <div class="flex gap-2 pt-3 border-t border-rosookh-border">
                            <a href="{{ route('adult.library.surah', $surah) }}" class="flex-1 btn-sm btn-primary text-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6z"></path></svg>
                                قراءة
                            </a>
                            <a href="{{ route('adult.plan.create', ['surah' => $surah->number]) }}" class="flex-1 btn-sm btn-outline text-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                خطة حفظ
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <!-- Empty State -->
        <div id="no-results" class="hidden text-center py-12">
            <svg class="w-16 h-16 mx-auto text-rosookh-textMuted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <h3 class="mt-4 text-lg font-medium text-rosookh-text">لا توجد نتائج</h3>
            <p class="text-rosookh-textMuted">جرب تغيير البحث أو الفلتر</p>
        </div>
    </div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('surah-search');
    const juzFilter = document.getElementById('juz-filter');
    const filterButtons = document.querySelectorAll('[data-filter]');
    const surahCards = document.querySelectorAll('.surah-card');
    const noResults = document.getElementById('no-results');
    const resultsCount = document.getElementById('results-count');

    let currentJuz = '';
    let currentSearch = '';

    function filterSurahs() {
        let visible = 0;
        const search = currentSearch.toLowerCase().trim();
        const juz = currentJuz === '' ? null : parseInt(currentJuz, 10);

        surahCards.forEach(card => {
            const surahNum = parseInt(card.dataset.surah, 10);
            const juzStart = parseInt(card.dataset.juzStart, 10);
            const juzEnd = parseInt(card.dataset.juzEnd, 10);
            const name = card.querySelector('h3').textContent.toLowerCase();
            const translit = card.querySelector('.surah-translit').textContent.toLowerCase();

            const matchesSearch = search === '' || name.includes(search) || translit.includes(search) || surahNum.toString() === search;
            // مطابقة رقمية دقيقة لنطاق الجزء (السورة تمتد من juzStart إلى juzEnd)
            const matchesJuz = juz === null || (juz >= juzStart && juz <= juzEnd);

            if (matchesSearch && matchesJuz) {
                card.classList.remove('hidden');
                visible++;
            } else {
                card.classList.add('hidden');
            }
        });

        noResults.classList.toggle('hidden', visible > 0);
        resultsCount.textContent = visible + ' سورة' + (juz !== null ? ' في الجزء ' + juz : '');
    }

    // Search input
    searchInput.addEventListener('input', (e) => {
        currentSearch = e.target.value;
        filterSurahs();
    });

    // Juz dropdown
    juzFilter.addEventListener('change', (e) => {
        currentJuz = e.target.value;
        filterSurahs();
    });

    // Quick filter buttons
    filterButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            // Update active state
            filterButtons.forEach(b => b.classList.remove('btn-primary', 'bg-rosookh-primary', 'text-rosookh-ink'));
            filterButtons.forEach(b => b.classList.add('btn-outline'));
            btn.classList.remove('btn-outline');
            btn.classList.add('btn-primary', 'bg-rosookh-primary', 'text-rosookh-ink');

            if (btn.dataset.filter === 'all') {
                currentJuz = '';
                juzFilter.value = '';
            } else if (btn.dataset.filter === 'juz') {
                currentJuz = btn.dataset.juz;
                juzFilter.value = btn.dataset.juz;
            }
            filterSurahs();
        });
    });
});
</script>
@endpush

</x-layouts.adult>
