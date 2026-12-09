// مكتبة القرآن: بناء بطاقات السور وتصفيتها.
//
// الصفحة كانت تبني ١١٤ بطاقة على السيرفر (نحو ٥٠٠ كيلوبايت HTML)، فصارت تُرسل
// بيانات قصيرة ويبنيها المتصفح. البحث والتصفية يعملان على كل السور.

(function () {
    'use strict';

    var dataNode = document.getElementById('library-data');
    var container = document.getElementById('surahs-container');

    if (!dataNode || !container) return;

    var surahs = [];

    try {
        surahs = JSON.parse(dataNode.textContent || '[]');
    } catch (error) {
        surahs = [];
    }

    function esc(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function card(surah) {
        var juzChips = (surah.juz || []).map(function (juz) {
            return '<span class="px-2 py-0.5 text-xs bg-rosookh-primary/10 text-rosookh-primary rounded">جزء ' + esc(juz) + '</span>';
        }).join('');

        return '' +
            '<article class="surah-card card border border-rosookh-border overflow-hidden transition-shadow group"' +
            ' data-surah="' + esc(surah.number) + '"' +
            ' data-juz-start="' + esc(surah.juzStart) + '"' +
            ' data-juz-end="' + esc(surah.juzEnd) + '"' +
            ' data-pages="' + esc(surah.pageStart) + '-' + esc(surah.pageEnd) + '">' +
            '<div class="p-4">' +
                '<div class="flex items-start justify-between mb-3">' +
                    '<div class="flex items-center gap-3">' +
                        '<span class="w-10 h-10 rounded-lg bg-rosookh-primary/10 flex items-center justify-center text-rosookh-primary font-heading font-bold text-lg">' + esc(surah.number) + '</span>' +
                        '<div>' +
                            '<h3 class="font-heading text-lg text-rosookh-text">' + esc(surah.name) + '</h3>' +
                            '<p class="surah-translit text-xs text-rosookh-textMuted">' + esc(surah.translit) + '</p>' +
                        '</div>' +
                    '</div>' +
                    '<span class="px-2 py-1 text-xs font-medium rounded-full ' + (surah.meccan ? 'badge badge-success' : 'badge badge-info') + '">' + (surah.meccan ? 'مكية' : 'مدنية') + '</span>' +
                '</div>' +
                '<div class="grid grid-cols-4 gap-2 text-center mb-3 p-3 bg-rosookh-secondary/50 rounded-button">' +
                    '<div><p class="text-xl font-bold text-rosookh-primary">' + esc(surah.ayahs) + '</p><p class="text-xs text-rosookh-textMuted">آية</p></div>' +
                    '<div><p class="text-xl font-bold text-rosookh-sage">' + esc(surah.pages) + '</p><p class="text-xs text-rosookh-textMuted">صفحة</p></div>' +
                    '<div><p class="text-xl font-bold text-rosookh-primary">' + esc(surah.juzCount) + '</p><p class="text-xs text-rosookh-textMuted">جزء</p></div>' +
                    '<div><p class="text-xl font-bold text-rosookh-blush">' + esc(surah.rukus) + '</p><p class="text-xs text-rosookh-textMuted">ركوع</p></div>' +
                '</div>' +
                (juzChips ? '<div class="flex flex-wrap gap-1 mb-3">' + juzChips + '</div>' : '') +
                '<div class="flex gap-2 pt-3 border-t border-rosookh-border">' +
                    '<a href="' + esc(surah.readUrl) + '" class="flex-1 btn-sm btn-primary text-center">' + readIcon() + ' قراءة</a>' +
                    '<a href="' + esc(surah.planUrl) + '" class="flex-1 btn-sm btn-outline text-center">' + planIcon() + ' خطة حفظ</a>' +
                '</div>' +
            '</div>' +
            '</article>';
    }

    function readIcon() {
        return '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6z"></path></svg>';
    }

    function planIcon() {
        return '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>';
    }

    container.innerHTML = surahs.map(card).join('');

    var cards = container.querySelectorAll('.surah-card');
    var searchInput = document.getElementById('surah-search');
    var juzFilter = document.getElementById('juz-filter');
    var filterButtons = document.querySelectorAll('[data-filter]');
    var noResults = document.getElementById('no-results');
    var resultsCount = document.getElementById('results-count');

    var currentJuz = '';
    var currentSearch = '';

    function filterSurahs() {
        var visible = 0;
        var search = currentSearch.toLowerCase().trim();
        var juz = currentJuz === '' ? null : parseInt(currentJuz, 10);

        cards.forEach(function (element) {
            var surahNum = parseInt(element.dataset.surah, 10);
            var juzStart = parseInt(element.dataset.juzStart, 10);
            var juzEnd = parseInt(element.dataset.juzEnd, 10);
            var name = element.querySelector('h3').textContent.toLowerCase();
            var translit = element.querySelector('.surah-translit').textContent.toLowerCase();

            var matchesSearch = search === '' || name.indexOf(search) !== -1
                || translit.indexOf(search) !== -1 || surahNum.toString() === search;
            var matchesJuz = juz === null || (juz >= juzStart && juz <= juzEnd);

            if (matchesSearch && matchesJuz) {
                element.classList.remove('hidden');
                visible++;
            } else {
                element.classList.add('hidden');
            }
        });

        noResults.classList.toggle('hidden', visible > 0);
        resultsCount.textContent = visible + ' سورة' + (juz !== null ? ' في الجزء ' + juz : '');
    }

    if (searchInput) {
        searchInput.addEventListener('input', function (event) {
            currentSearch = event.target.value;
            filterSurahs();
        });
    }

    if (juzFilter) {
        juzFilter.addEventListener('change', function (event) {
            currentJuz = event.target.value;
            filterSurahs();
        });
    }

    filterButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            filterButtons.forEach(function (other) {
                other.classList.remove('btn-primary', 'bg-rosookh-primary', 'text-white');
                other.classList.add('btn-outline');
            });
            button.classList.remove('btn-outline');
            button.classList.add('btn-primary', 'bg-rosookh-primary', 'text-white');

            if (button.dataset.filter === 'all') {
                currentJuz = '';
                if (juzFilter) juzFilter.value = '';
            } else if (button.dataset.filter === 'juz') {
                currentJuz = button.dataset.juz;
                if (juzFilter) juzFilter.value = button.dataset.juz;
            }

            filterSurahs();
        });
    });
})();
