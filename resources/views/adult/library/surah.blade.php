<x-layouts.adult>
    @php
        $tasmeeAyahs = $ayahs->map(fn ($ayah) => [
            'id' => $ayah->id,
            'number' => $ayah->number_in_surah,
            'text' => $ayah->text_uthmani,
            'page' => $ayah->page_number ?? 1,
        ])->values();
    @endphp
    <div class="space-y-6">
        <x-quran.surah-story :story="$surah->story" />

        <!-- Surah Header -->
        <div class="card p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
                <div class="flex items-center gap-4">
                    <a href="{{ route('adult.library.index') }}" class="p-2 text-rosookh-textMuted hover:text-rosookh-primary transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="w-14 h-14 rounded-xl bg-rosookh-primary/10 flex items-center justify-center text-rosookh-primary font-heading font-bold text-2xl">
                                {{ $surah->number }}
                            </span>
                            <div>
                                <h1 class="font-heading text-3xl text-rosookh-text">{{ $surah->name_ar }}</h1>
                                <p class="text-rosookh-textMuted">{{ $surah->name_transliteration }} • {{ $surah->name_en }}</p>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2 text-sm">
                            <span class="px-3 py-1 rounded-full
                                @if($surah->revelation_type === 'meccan') badge badge-success
                                @else badge badge-info @endif">
                                {{ $surah->revelation_type === 'meccan' ? 'مكية' : 'مدنية' }}
                            </span>
                            <span class="px-3 py-1 rounded-full bg-rosookh-secondary/50 text-rosookh-text">
                                {{ $surah->ayah_count }} آية
                            </span>
                            <span class="px-3 py-1 rounded-full bg-rosookh-primary/10 text-rosookh-primary">
                                {{ $surah->getPagesCount() }} صفحة
                            </span>
                            <span class="px-3 py-1 rounded-full bg-rosookh-blush/10 text-rosookh-blush">
                                أجزاء: {{ implode(', ', $surah->getJuzList()) }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex flex-wrap items-center gap-3">
                    <select id="reciter-select" class="input w-auto">
                        @foreach ($recitations as $recitation)
                            <option value="{{ $recitation->slug }}" {{ $recitation->is_default ? 'selected' : '' }}>
                                {{ $recitation->name_ar }}
                            </option>
                        @endforeach
                    </select>
                    <select id="script-select" class="input w-auto">
                        <option value="uthmani" selected>رسم عثماني</option>
                        <option value="simple">نص مبسط</option>
                    </select>
                    <select id="ayah-jump-select" class="input w-auto" aria-label="اختر آية للاستماع">
                        <option value="">آية محددة للاستماع</option>
                        @foreach ($ayahs as $ayah)
                            <option value="{{ $ayah->number_in_surah }}">الآية {{ $ayah->number_in_surah }}</option>
                        @endforeach
                    </select>
                    <button id="tasmee-open" class="btn-secondary">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18.5a6.5 6.5 0 006.5-6.5M12 18.5A6.5 6.5 0 015.5 12M12 18.5V21m-4 0h8M12 3a3 3 0 00-3 3v6a3 3 0 006 0V6a3 3 0 00-3-3z"></path></svg>
                        تسميع
                    </button>
                    <button id="play-all-btn" class="btn-primary">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span id="play-all-label">تشغيل السورة كاملة</span>
                    </button>
                    <button id="restart-surah-btn" class="btn-secondary hidden">من البداية</button>
                </div>
            </div>

            <!-- Audio Player (Full Surah) -->
            <div id="surah-audio-player" class="audio-player hidden">
                <button id="surah-play-btn" class="audio-player-btn" aria-label="تشغيل">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                </button>
                <div class="flex-1">
                    <div class="audio-progress" id="surah-progress-bar">
                        <div class="audio-progress-bar" id="surah-progress-fill" style="width: 0%"></div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-rosookh-textMuted mt-1">
                        <span id="surah-current-time">0:00</span>
                        <span id="surah-duration">0:00</span>
                    </div>
                </div>
                <button id="surah-stop-btn" class="audio-player-btn hidden" aria-label="إيقاف">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12"/></svg>
                </button>
            </div>

        </div>

        <!-- Bismillah -->
        @if ($surah->bismillah_pre && $surah->number !== 1)
            <div class="bg-gradient-to-r from-rosookh-primary/10 to-rosookh-surface2 rounded-xl p-6 text-center my-4 border border-rosookh-primary/20">
                <p class="quran-text text-3xl text-rosookh-primary leading-relaxed">
                    بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ
                </p>
            </div>
        @endif

        <!-- Ayahs -->
        <div class="card overflow-hidden">
            <div class="p-4 border-b border-rosookh-border flex items-center justify-between">
                <h2 class="font-heading text-lg text-rosookh-text">آيات السورة</h2>
                <div class="flex items-center gap-2">
                    <label class="flex items-center gap-2 text-sm text-rosookh-textMuted cursor-pointer">
                        <input type="checkbox" id="show-ayah-numbers" checked class="w-4 h-4 text-rosookh-primary border-rosookh-border rounded focus:ring-rosookh-primary">
                        أرقام الآيات
                    </label>
                    <label class="flex items-center gap-2 text-sm text-rosookh-textMuted cursor-pointer">
                        <input type="checkbox" id="show-translation" class="w-4 h-4 text-rosookh-primary border-rosookh-border rounded focus:ring-rosookh-primary">
                        الترجمة (قريباً)
                    </label>
                </div>
            </div>

            {{-- تسميع مباشر على الصفحة: المايك فوق الآيات نفسها --}}
            <div class="sticky top-16 z-30 bg-rosookh-bg/95 backdrop-blur px-4 py-3 border-b border-rosookh-border">
                <div class="flex flex-wrap items-center gap-2">
                    <button id="inline-mic" type="button" class="btn-primary btn-sm" aria-label="ابدأ التسميع الدقيق">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a5.5 5.5 0 005.5-5.5V6a5.5 5.5 0 00-11 0v7a5.5 5.5 0 005.5 5.5z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M5 12v.5a7 7 0 0014 0V12M12 19.5V22"></path></svg>
                        <span id="inline-mic-label">سمّع بصوتك</span>
                    </button>
                    <button id="inline-hint" type="button" class="btn-outline btn-sm">تلميح للكلمة التالية</button>
                    <button id="inline-restart" type="button" class="btn-outline btn-sm">إعادة من البداية</button>
                    <span id="inline-counter" class="text-sm text-rosookh-textMuted">سمّع الآيات بالميكروفون — كل كلمة تصيبها تظهر</span>
                </div>
                <p id="inline-heard" class="mt-2 text-sm text-rosookh-textMuted min-h-[1.25rem]"></p>
                <div id="inline-support" class="hidden mt-2 rounded-button border border-rosookh-primary/40 bg-rosookh-primary/10 px-3 py-2 text-sm text-rosookh-primary"></div>
                <div id="inline-alert" class="hidden mt-2 rounded-button border px-3 py-2 text-sm"></div>
            </div>

            <div class="divide-y divide-rosookh-border/50" id="ayahs-container">
                @foreach ($ayahs as $ayah)
                    <article class="ayah-item p-4 hover:bg-rosookh-secondary/30 transition-colors relative"
                             id="ayah-{{ $ayah->number_in_surah }}"
                             data-ayah="{{ $ayah->number_in_surah }}"
                             data-ayah-id="{{ $ayah->id }}">
                        <!-- Ayah Number -->
                        @if ($ayah->sajdah)
                            <div class="absolute -top-2 -left-2 w-6 h-6 bg-rosookh-leaf text-white text-xs rounded-full flex items-center justify-center" title="سجدة">
                                ۩
                            </div>
                        @endif

                        <div class="flex flex-col md:flex-row md:items-start gap-4">
                            <!-- Number -->
                            <div class="flex-shrink-0 w-12 text-center">
                                <span class="ayah-number block text-rosookh-textMuted font-mono">
                                    {{ $ayah->number_in_surah }}
                                </span>
                            </div>

                            <!-- Text -->
                            <div class="flex-1 min-w-0">
                                <p class="quran-text text-right leading-loose" dir="rtl">
                                    @foreach (preg_split('/\s+/u', trim($ayah->text_uthmani)) as $word)
                                        <span class="ayah-word">{{ $word }}</span>{{ ' ' }}
                                    @endforeach
                                </p>
                            </div>

                            <!-- Actions -->
                            <div class="flex flex-col gap-1 md:flex-row md:items-center">
                                <button class="ayah-mic-btn p-2 rounded-full bg-rosookh-secondary/50 hover:bg-rosookh-primary hover:text-white transition-colors text-rosookh-text"
                                        data-ayah-number="{{ $ayah->number_in_surah }}"
                                        title="سمّع هذه الآية بصوتك"
                                        aria-label="سمّع الآية {{ $ayah->number_in_surah }} بالميكروفون">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a5.5 5.5 0 005.5-5.5V6a5.5 5.5 0 00-11 0v7a5.5 5.5 0 005.5 5.5z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M5 12v.5a7 7 0 0014 0V12M12 19.5V22"></path></svg>
                                </button>
                                <button class="ayah-audio-btn p-2 rounded-full bg-rosookh-secondary/50 hover:bg-rosookh-primary hover:text-white transition-colors text-rosookh-text"
                                        data-ayah-id="{{ $ayah->id }}"
                                        aria-label="تشغيل الآية">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5zm14 14H5V7h14v12z"></path></svg>
                                </button>
                                <button class="ayah-copy-btn p-2 rounded-full bg-rosookh-secondary/50 hover:bg-rosookh-sage/12 hover:text-rosookh-sage transition-colors text-rosookh-text"
                                        data-ayah-text="{{ $ayah->text_uthmani }}"
                                        aria-label="نسخ الآية">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                </button>
                                @php($isSaved = in_array($ayah->id, $savedAyahIds ?? [], true))
                                <button class="ayah-bookmark-btn p-2 rounded-full transition-colors {{ $isSaved ? 'bg-rosookh-primary/15 text-rosookh-primary' : 'bg-rosookh-secondary/50 hover:bg-rosookh-primary/15 hover:text-rosookh-primary text-rosookh-text' }}"
                                        data-ayah-id="{{ $ayah->id }}"
                                        data-saved="{{ $isSaved ? '1' : '0' }}"
                                        title="{{ $isSaved ? 'إزالة من المحفوظات' : 'حفظ الآية في المحفوظات' }}"
                                        aria-label="{{ $isSaved ? 'إزالة الآية من المحفوظات' : 'حفظ الآية في المحفوظات' }}">
                                    @if ($isSaved)
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M6.75 3A1.75 1.75 0 005 4.75v16.5l7-3.5 7 3.5V4.75A1.75 1.75 0 0017.25 3H6.75z"></path></svg>
                                    @else
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path></svg>
                                    @endif
                                </button>
                            </div>
                        </div>

                        <x-quran.tafsir :entry="$ayah->tafsirFor('adult')" />
                    </article>
                @endforeach
            </div>
        </div>

        <!-- Navigation -->
        <div class="card p-4 flex items-center justify-between">
            @if ($prevSurah = $surahs->where('number', $surah->number - 1)->first())
                <a href="{{ route('adult.library.surah', $prevSurah) }}" class="btn-secondary">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    السورة السابقة
                </a>
            @else
                <div class="w-32"></div>
            @endif

            <a href="{{ route('adult.library.index') }}" class="btn-outline">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
                الفهرس
            </a>

            @if ($nextSurah = $surahs->where('number', $surah->number + 1)->first())
                <a href="{{ route('adult.library.surah', $nextSurah) }}" class="btn-secondary">
                    السورة التالية
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                </a>
            @else
                <div class="w-32"></div>
            @endif
        </div>
    </div>

    <!-- وضع التسميع الصوتي -->
    <style>
        .tasmee-word { display: inline-block; padding: 0 .3rem; border-radius: .5rem; transition: opacity .25s ease, filter .25s ease, background-color .25s ease, color .25s ease; }
        .tasmee-word.is-hidden { filter: blur(7px); opacity: .35; user-select: none; }
        .tasmee-word.is-ok { color: var(--color-rosookh-leaf, #a8c686); }
        .tasmee-word.is-bad { color: #fff; background-color: rgba(217, 106, 106, .35); animation: tasmee-shake .35s ease; }
        @keyframes tasmee-shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-4px); }
            75% { transform: translateX(4px); }
        }
        /* التسميع المباشر على الصفحة */
        .ayah-word.is-tasmee-hidden { filter: blur(7px); opacity: .35; user-select: none; }
        .ayah-word.is-tasmee-ok { color: var(--color-rosookh-leaf, #a8c686); }
        .ayah-word.is-tasmee-hint { color: var(--color-rosookh-primary, #C9B27A); border-bottom: 1px dashed currentColor; }
        .ayah-word.is-tasmee-bad { color: #fff; background-color: rgba(217, 106, 106, .35); animation: tasmee-shake .35s ease; }
        .ayah-item.is-tasmee-active { background-color: rgba(201, 178, 122, .1); box-shadow: inset 0 0 0 1px rgba(201, 178, 122, .45); }
        .ayah-item.is-tasmee-done .ayah-number::after { content: '✓'; margin-inline-start: .35rem; color: var(--color-rosookh-leaf, #a8c686); }

        .tasmee-controls { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
        .tasmee-modes { display: inline-flex; gap: .25rem; padding: .25rem; border-radius: .75rem; background: rgba(255, 255, 255, .06); }
        .tasmee-mode-btn { padding: .5rem 1rem; border-radius: .6rem; font-size: .875rem; color: var(--color-rosookh-textMuted, #8FA79B); transition: background-color .2s ease, color .2s ease; }
        .tasmee-mode-btn.is-active { background-color: var(--color-rosookh-primary, #C9B27A); color: #FFFFFF; }
        .tasmee-goto { display: flex; align-items: center; gap: .5rem; font-size: .875rem; color: var(--color-rosookh-textMuted, #8FA79B); }
        .mushaf-frame { background: linear-gradient(180deg, rgba(201, 178, 122, .10), rgba(201, 178, 122, .02)); border: 1px solid rgba(201, 178, 122, .3); border-radius: 1rem; padding: 1.25rem; }
        .mushaf-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; padding-bottom: .75rem; margin-bottom: 1rem; border-bottom: 1px solid rgba(201, 178, 122, .25); font-size: .8rem; color: var(--color-rosookh-textMuted, #8FA79B); }
        .tasmee-mushaf-ayah { border-radius: .5rem; padding: 0 .1rem; transition: background-color .3s ease; }
        .tasmee-mushaf-ayah.is-current { background-color: rgba(201, 178, 122, .12); }
        .mushaf-number { display: inline-flex; align-items: center; justify-content: center; width: 1.7em; height: 1.7em; margin: 0 .25rem; border: 1px solid rgba(201, 178, 122, .5); border-radius: 9999px; font-size: .5em; line-height: 1; color: var(--color-rosookh-primary, #C9B27A); vertical-align: middle; }
        .tasmee-page-nav { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; padding-top: .75rem; border-top: 1px solid rgba(201, 178, 122, .2); }
        .tasmee-page-nav button:disabled { opacity: .35; cursor: not-allowed; }
        .ayah-item.is-focused { outline: 2px solid var(--color-rosookh-primary, #C9B27A); outline-offset: -3px; border-radius: .75rem; }
        .ayah-word { border-radius: .3rem; transition: color .2s ease, background-color .2s ease; }
        .ayah-item.is-reciting { background-color: rgba(201, 178, 122, .16); box-shadow: inset 0 0 0 1px rgba(201, 178, 122, .5); }
        .ayah-item.is-reciting .ayah-word { color: var(--color-rosookh-primary, #C9B27A); }
    </style>

    <div id="tasmee-panel" class="fixed inset-0 z-50 hidden bg-rosookh-bgDeep/95 backdrop-blur-sm overflow-y-auto">
        <div class="max-w-4xl mx-auto px-4 py-6 sm:py-10 space-y-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="eyebrow">تسميع صوتي</span>
                    <h2 class="page-title text-xl mt-1">{{ $surah->name_ar }}</h2>
                    <p id="tasmee-counter" class="text-sm text-rosookh-textMuted mt-1">آية ١ من {{ $ayahs->count() }}</p>
                </div>
                <button id="tasmee-close" class="btn-outline btn-sm">إغلاق</button>
            </div>

            <div class="tasmee-controls">
                <div class="tasmee-modes" role="tablist" aria-label="وضع التسميع">
                    <button id="tasmee-mode-single" class="tasmee-mode-btn is-active" aria-pressed="true">آية واحدة</button>
                    <button id="tasmee-mode-surah" class="tasmee-mode-btn" aria-pressed="false">السورة كاملة (مصحف)</button>
                </div>
                <label class="tasmee-goto">
                    <span>انتقل إلى آية</span>
                    <select id="tasmee-goto" class="input w-auto"></select>
                </label>
            </div>

            <div class="progress">
                <div id="tasmee-progress" class="progress-bar" style="width: 0%"></div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3">
                <button id="tasmee-listen" class="btn-secondary btn-sm">استمع للآية</button>
                <button id="tasmee-mic" class="btn-primary">ابدأ التسميع</button>
                <button id="tasmee-retry" class="btn-outline btn-sm">إعادة المحاولة</button>
                <button id="tasmee-prev" class="btn-outline btn-sm">الآية السابقة</button>
                <button id="tasmee-next" class="btn-secondary btn-sm">الآية التالية</button>
                <button id="tasmee-restart" class="btn-outline btn-sm">من أول السورة</button>
            </div>

            <div id="tasmee-support" class="hidden card p-4 border border-rosookh-blush/40 text-sm text-rosookh-blush"></div>

            <div class="card p-6">
                <div id="tasmee-single-view">
                    <div id="tasmee-words" class="flex flex-wrap justify-center gap-x-2 gap-y-3 quran-text text-2xl sm:text-3xl leading-loose" dir="rtl"></div>
                </div>

                <div id="tasmee-mushaf-view" class="hidden">
                    <div class="mushaf-frame">
                        <div class="mushaf-head">
                            <span>سورة {{ $surah->name_ar }}</span>
                            <span id="tasmee-page-label">صفحة {{ $surah->page_start }}</span>
                        </div>
                        <div id="tasmee-mushaf" class="quran-text text-2xl sm:text-3xl leading-loose" dir="rtl" style="text-align: justify; text-align-last: center;"></div>
                        <div class="tasmee-page-nav">
                            <button id="tasmee-page-prev" class="btn-outline btn-sm">الصفحة السابقة</button>
                            <span id="tasmee-page-counter" class="text-xs text-rosookh-textMuted"></span>
                            <button id="tasmee-page-next" class="btn-secondary btn-sm">الصفحة التالية</button>
                        </div>
                    </div>
                </div>

                <div id="tasmee-heard" class="mt-5 text-center text-sm text-rosookh-textMuted min-h-[1.5rem]">
                    اضغط «ابدأ التسميع» واتلُ الآية بصوت واضح
                </div>

                <div id="tasmee-alert" class="hidden mt-3 rounded-button border border-rosookh-blush/50 bg-rosookh-blush/10 px-4 py-3 text-center text-sm text-rosookh-blush"></div>
                <div id="tasmee-success" class="hidden mt-3 rounded-button border border-rosookh-leaf/40 bg-rosookh-leaf/10 px-4 py-3 text-center text-sm text-rosookh-leaf"></div>
                @if ($nextSurah)
                    <a id="tasmee-next-surah" href="{{ route('adult.library.surah', $nextSurah) }}" class="hidden btn-primary mt-4 w-full text-center">
                        السورة التالية: {{ $nextSurah->name_ar }}
                    </a>
                @endif
            </div>

        </div>
    </div>

@push('scripts')
<script src="{{ asset('js/tasmee-server.js') }}"></script>
<script>
// تقدّم التسميع محفوظ على الحساب: localStorage يسرّع العرض، والخادم يجعل نفس
// الحفظ يظهر في أي متصفح يفتح به المستخدم حسابه.
window.rosookhTasmeeSync = (() => {
    const surahId = @json($surah->id);
    const loadUrl = @json(route('api.tasmee.progress.show', $surah));
    const storeUrl = @json(route('api.tasmee.progress.store', $surah));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let timer = null;
    let pending = {};
    let loaded = null;

    function flush() {
        if (!Object.keys(pending).length) return Promise.resolve();

        const body = pending;
        pending = {};

        return fetch(storeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ payload: body }),
            keepalive: true,
        }).then(response => {
            if (!response.ok) throw new Error(`Progress save failed (${response.status})`);
        }).catch(() => {
            pending = { ...body, ...pending };
            clearTimeout(timer);
            timer = setTimeout(flush, 1500);
        });
    }

    return {
        surahId,
        load() {
            if (!loaded) {
                loaded = fetch(loadUrl, { headers: { 'Accept': 'application/json' } })
                    .then(response => (response.ok ? response.json() : null))
                    .then(data => data?.payload || null)
                    .catch(() => null);
            }

            return loaded;
        },
        save(patch) {
            pending = { ...pending, ...patch };
            clearTimeout(timer);
            timer = setTimeout(flush, 2000);
        },
        flush,
    };
})();

window.addEventListener('pagehide', () => window.rosookhTasmeeSync?.flush());
</script>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const audio = new Audio();
    let currentBtn = null;
    let surahAudio = new Audio();
    let isPlayingSurah = false;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    // Single ayah playback
    document.querySelectorAll('.ayah-audio-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.stopPropagation();

            // نفس الآية تُتلى الآن؟ الضغط مرة أخرى يوقفها
            if (currentBtn === btn && !audio.paused) {
                stopSingleAyahPlayback();
                return;
            }

            const ayahId = btn.dataset.ayahId;
            const reciter = document.getElementById('reciter-select').value;

            // إذا كان تشغيل السورة جارياً: يتوقف ويُكمل من هذه الآية بدل تشغيل صوتين معاً
            if (isPlayingSurah) {
                const targetIndex = playlist.indexOf(ayahId);
                if (targetIndex >= 0) {
                    startSurahFrom(targetIndex);
                    return;
                }
            }

            stopFullPlayback();

            try {
                // Fetch audio URL
                const response = await fetch(`/api/quran/audio/${ayahId}/${reciter}`);
                const data = await response.json();

                if (data?.file_path) {
                    // Stop current
                    if (currentBtn) {
                        currentBtn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5zm14 14H5V7h14v12z"></path></svg>';
                        currentBtn.classList.remove('bg-rosookh-primary', 'text-white');
                    }

                    audio.src = data.file_path;
                    await audio.play();

                    btn.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12"/></svg>';
                    btn.classList.add('bg-rosookh-primary', 'text-white');
                    btn.setAttribute('aria-label', 'إيقاف الآية');
                    currentBtn = btn;

                    document.querySelectorAll('.ayah-item.is-reciting').forEach(el => el.classList.remove('is-reciting'));
                    const ayahItem = btn.closest('.ayah-item');
                    ayahItem?.classList.add('is-reciting');
                    ayahItem?.scrollIntoView({ behavior: 'smooth', block: 'center' });

                    audio.onended = () => {
                        btn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5zm14 14H5V7h14v12z"></path></svg>';
                        btn.classList.remove('bg-rosookh-primary', 'text-white');
                        btn.setAttribute('aria-label', 'تشغيل الآية');
                        btn.closest('.ayah-item')?.classList.remove('is-reciting');
                        currentBtn = null;
                    };
                }
            } catch (err) {
                console.error('Audio error:', err);
            }
        });
    });

    // Copy ayah
    document.querySelectorAll('.ayah-copy-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const text = btn.dataset.ayahText;
            navigator.clipboard.writeText(text).then(() => {
                // Visual feedback
                btn.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>';
                btn.classList.add('bg-rosookh-leaf/15', 'text-rosookh-leaf');
                setTimeout(() => {
                    btn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>';
                    btn.classList.remove('bg-rosookh-leaf/15', 'text-rosookh-leaf');
                }, 1500);
            });
        });
    });

    // حفظ الآية في المحفوظات (وزر الحفظ في صفحة المحفوظات)
    const bookmarkIcon = (saved) => saved
        ? '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M6.75 3A1.75 1.75 0 005 4.75v16.5l7-3.5 7 3.5V4.75A1.75 1.75 0 0017.25 3H6.75z"></path></svg>'
        : '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path></svg>';

    let bookmarkToastTimer = null;
    function showBookmarkToast(message, isError = false) {
        let toast = document.getElementById('saved-ayah-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'saved-ayah-toast';
            toast.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 z-[60] px-4 py-2 rounded-full text-sm shadow-lg transition-opacity duration-200';
            document.body.appendChild(toast);
        }

        toast.textContent = message;
        toast.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 z-[60] px-4 py-2 rounded-full text-sm shadow-lg transition-opacity duration-200 ' +
            (isError ? 'bg-red-600 text-white' : 'bg-rosookh-primary text-white');
        toast.style.opacity = '1';

        clearTimeout(bookmarkToastTimer);
        bookmarkToastTimer = setTimeout(() => {
            toast.style.opacity = '0';
        }, 2200);
    }

    document.querySelectorAll('.ayah-bookmark-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.stopPropagation();
            if (btn.dataset.busy === '1') return;
            btn.dataset.busy = '1';

            try {
                const res = await fetch('{{ route('adult.library.saved.toggle') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ ayah_id: Number(btn.dataset.ayahId) }),
                });

                if (!res.ok) throw new Error('HTTP ' + res.status);

                const data = await res.json();
                btn.dataset.saved = data.saved ? '1' : '0';
                btn.innerHTML = bookmarkIcon(data.saved);
                btn.classList.toggle('bg-rosookh-primary/15', data.saved);
                btn.classList.toggle('text-rosookh-primary', data.saved);
                btn.classList.toggle('bg-rosookh-secondary/50', ! data.saved);
                btn.title = data.saved ? 'إزالة من المحفوظات' : 'حفظ الآية في المحفوظات';
                btn.setAttribute('aria-label', data.saved ? 'إزالة الآية من المحفوظات' : 'حفظ الآية في المحفوظات');
                showBookmarkToast(data.saved ? 'حُفظت الآية — تجدها في «الآيات المحفوظة»' : 'أُزيلت الآية من المحفوظات');
            } catch (err) {
                console.error('Bookmark error:', err);
                showBookmarkToast('تعذر حفظ الآية، حاول مرة أخرى.', true);
            } finally {
                btn.dataset.busy = '0';
            }
        });
    });

    // Reciter change
    document.getElementById('reciter-select').addEventListener('change', () => {
        audio.pause();
        audio.currentTime = 0;
        if (currentBtn) {
            currentBtn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5zm14 14H5V7h14v12z"></path></svg>';
            currentBtn.classList.remove('bg-rosookh-primary', 'text-white');
            currentBtn = null;
        }
    });

    // Script change (reload page with different script)
    document.getElementById('script-select').addEventListener('change', (e) => {
        const url = new URL(window.location.href);
        url.searchParams.set('script', e.target.value);
        window.location.href = url.toString();
    });

    // الاستماع لآية محددة يختارها المستخدم من القائمة
    const ayahJumpSelect = document.getElementById('ayah-jump-select');
    ayahJumpSelect?.addEventListener('change', () => {
        const number = parseInt(ayahJumpSelect.value, 10);
        if (Number.isNaN(number)) return;

        const item = document.querySelector(`.ayah-item[data-ayah="${number}"]`);
        if (!item) return;

        document.querySelectorAll('.ayah-item.is-focused').forEach(el => el.classList.remove('is-focused'));
        item.classList.add('is-focused');
        item.scrollIntoView({ behavior: 'smooth', block: 'center' });
        item.querySelector('.ayah-audio-btn')?.click();
    });

    // Play full surah: تشغيل متسلسل لآيات السورة (لا يعتمد على ملف سورة كاملة)
    const playlist = [...document.querySelectorAll('.ayah-item')].map(item => item.dataset.ayahId);
    const playerEl = document.getElementById('surah-audio-player');
    const playAllBtn = document.getElementById('play-all-btn');
    const playAllLabel = document.getElementById('play-all-label');
    const restartSurahBtn = document.getElementById('restart-surah-btn');
    const LISTENING_KEY = 'rosookh:surah-listening:{{ $surah->id }}';

    let playlistIndex = 0;
    let playerPaused = false;
    let pendingSeek = 0;
    let resumeState = null;

    try {
        resumeState = JSON.parse(localStorage.getItem(LISTENING_KEY) || 'null');
    } catch (e) {
        resumeState = null;
    }

    // مكان التوقف المحفوظ (آخر آية + الثواني داخلها)
    function savedPosition() {
        if (!resumeState) return null;

        const index = Number(resumeState.index);
        const time = Number(resumeState.time);
        if (!Number.isInteger(index) || index < 0 || index >= playlist.length) return null;
        if (index === 0 && (!Number.isFinite(time) || time < 3)) return null;

        return { index, time: Number.isFinite(time) ? Math.max(0, time) : 0 };
    }

    function refreshPlayAllLabel() {
        const pos = savedPosition();

        if (playAllLabel) {
            playAllLabel.textContent = pos
                ? `متابعة الاستماع من الآية ${pos.index + 1}`
                : 'تشغيل السورة كاملة';
        }

        restartSurahBtn?.classList.toggle('hidden', !pos);
    }

    function savePosition() {
        resumeState = {
            index: Math.min(playlistIndex, Math.max(0, playlist.length - 1)),
            time: Math.max(0, surahAudio.currentTime || 0),
        };

        try {
            localStorage.setItem(LISTENING_KEY, JSON.stringify(resumeState));
        } catch (e) {}

        window.rosookhTasmeeSync?.save({ listening: resumeState });

        refreshPlayAllLabel();
    }

    function clearPosition() {
        resumeState = null;

        try {
            localStorage.removeItem(LISTENING_KEY);
        } catch (e) {}

        window.rosookhTasmeeSync?.save({ listening: null });

        refreshPlayAllLabel();
    }

    refreshPlayAllLabel();

    // نجيب المحفوظ على الحساب (من متصفح آخر) ونستخدمه إن كان أحدث من محفوظ هذا المتصفح
    window.rosookhTasmeeSync?.load().then(payload => {
        if (!payload) return;

        if (payload.listening && (!resumeState || (payload.listening.at || 0) > (resumeState.at || 0))) {
            resumeState = payload.listening;

            try {
                localStorage.setItem(LISTENING_KEY, JSON.stringify(resumeState));
            } catch (error) {
                // تجاهل
            }

            refreshPlayAllLabel();
        }

    });

    function stopSingleAyahPlayback() {
        audio.pause();
        audio.currentTime = 0;
        if (currentBtn) {
            currentBtn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5zm14 14H5V7h14v12z"></path></svg>';
            currentBtn.classList.remove('bg-rosookh-primary', 'text-white');
            currentBtn.setAttribute('aria-label', 'تشغيل الآية');
            currentBtn.closest('.ayah-item')?.classList.remove('is-reciting');
            currentBtn = null;
        }
    }

    function stopFullPlayback() {
        const hasProgress = playlistIndex > 0 || (surahAudio.currentTime || 0) > 3;

        surahAudio.pause();
        if (hasProgress) savePosition(); // نحفظ مكان التوقف بدل الرجوع للبداية

        playerPaused = true;
        isPlayingSurah = false;
        document.querySelectorAll('.ayah-item').forEach(item => item.classList.remove('is-reciting'));
        playerEl.classList.add('hidden');
        playAllBtn.classList.remove('hidden');
        updateSurahPlayerUI();
    }

    async function startSurahFrom(index, startAt = 0) {
        playlistIndex = Math.max(0, Math.min(playlist.length - 1, index));
        pendingSeek = Math.max(0, startAt || 0);
        playerPaused = false;
        isPlayingSurah = true;
        playerEl.classList.remove('hidden');
        playAllBtn.classList.add('hidden');
        updateSurahPlayerUI();
        await playCurrentAyah();
    }

    // يوقف كل صوت في الصفحة (تستدعيه لوحة التسميع قبل تشغيل صوتها)
    window.rosookhStopAudio = () => {
        stopSingleAyahPlayback();
        stopFullPlayback();
    };

    // تحميل الآية التالية مسبقاً: يمنع الفراغ بين الآيات في التشغيل المتسلسل
    const prefetched = new Set();
    function prefetchAyah(index) {
        const ayahId = playlist[index];
        if (!ayahId) return;

        const reciter = document.getElementById('reciter-select').value;
        const key = `${ayahId}:${reciter}`;
        if (prefetched.has(key)) return;
        prefetched.add(key);

        fetch(`/api/quran/audio/${ayahId}/${reciter}`)
            .then(res => (res.ok ? res.json() : null))
            .then(data => {
                const url = data?.file_path || data?.url;
                if (!url) return;

                const pre = new Audio();
                pre.preload = 'auto';
                pre.src = url;
                pre.load(); // يُخزّن الملف في كاش المتصفح → التشغيل التالي فوري
            })
            .catch(() => {});
    }

    prefetchAyah(0);

    async function playCurrentAyah() {
        if (playlistIndex >= playlist.length || playerPaused) {
            if (playlistIndex >= playlist.length) {
                isPlayingSurah = false;
                document.getElementById('play-all-btn').classList.remove('hidden');
                document.getElementById('surah-audio-player').classList.add('hidden');
            }
            return;
        }

        const reciter = document.getElementById('reciter-select').value;

        try {
            const response = await fetch(`/api/quran/audio/${playlist[playlistIndex]}/${reciter}`);
            const data = await response.json();
            const url = data?.url || data?.file_path;

            if (!url) {
                playlistIndex++;
                return playCurrentAyah();
            }

            surahAudio.src = url;

            // نطبّق مكان التوقف بعد ما يصير الملف جاهزاً، بعدها نكمل التشغيل
            if (pendingSeek > 0) {
                const seekTo = pendingSeek;
                pendingSeek = 0;

                await new Promise(resolve => {
                    const applySeek = () => {
                        try {
                            surahAudio.currentTime = seekTo;
                        } catch (e) {}
                        resolve();
                    };

                    if (surahAudio.readyState >= 1) {
                        applySeek();
                    } else {
                        surahAudio.addEventListener('loadedmetadata', applySeek, { once: true });
                    }
                });
            }

            await surahAudio.play();

            prefetchAyah(playlistIndex + 1);

            const ayahNumber = playlistIndex + 1;
            document.getElementById('surah-duration').textContent = `آية ${ayahNumber} / ${playlist.length}`;

            // تلوين الآية التي تُتلى حالياً والانتقال إليها
            document.querySelectorAll('.ayah-item').forEach((item, i) => {
                item.classList.toggle('is-reciting', i === playlistIndex);
            });

            document.querySelectorAll('.ayah-item')[playlistIndex]
                ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (err) {
            console.error('Surah audio error:', err);
            playlistIndex++;
            return playCurrentAyah();
        }
    }

    playAllBtn.addEventListener('click', () => {
        stopSingleAyahPlayback();

        // إذا في مكان موقوف محفوظ، نكمل منه بدل ما نبدأ من أول السورة
        const pos = savedPosition();
        startSurahFrom(pos ? pos.index : 0, pos ? pos.time : 0);
    });

    restartSurahBtn?.addEventListener('click', () => {
        stopSingleAyahPlayback();
        clearPosition();
        startSurahFrom(0);
    });

    surahAudio.addEventListener('ended', () => {
        if (!isPlayingSurah || playerPaused) return;

        playlistIndex++;

        if (playlistIndex >= playlist.length) {
            isPlayingSurah = false;
            clearPosition();
            playerEl.classList.add('hidden');
            playAllBtn.classList.remove('hidden');
            updateSurahPlayerUI();
            document.querySelectorAll('.ayah-item').forEach(item => item.classList.remove('is-reciting'));
            return;
        }

        playCurrentAyah();
    });

    document.getElementById('surah-stop-btn').addEventListener('click', () => {
        stopFullPlayback();
    });

    // تشغيل/إيقاف مؤقت داخل المشغّل: يوقف بنفس المكان ويكمّل منه عند الضغط مرة ثانية
    document.getElementById('surah-play-btn').addEventListener('click', async () => {
        if (isPlayingSurah) {
            surahAudio.pause();
            isPlayingSurah = false;
            playerPaused = true;
            savePosition();
            updateSurahPlayerUI();
            return;
        }

        if (surahAudio.src) {
            try {
                await surahAudio.play();
                isPlayingSurah = true;
                playerPaused = false;
                updateSurahPlayerUI();
                return;
            } catch (e) {
                console.error('Surah resume error:', e);
            }
        }

        const pos = savedPosition();
        startSurahFrom(pos ? pos.index : playlistIndex, pos ? pos.time : 0);
    });

    // شريط التقدّم + حفظ المكان أثناء التشغيل (حتى لو قفل الصفحة)
    surahAudio.addEventListener('timeupdate', () => {
        if (!surahAudio.duration) return;

        const percent = (surahAudio.currentTime / surahAudio.duration) * 100;
        document.getElementById('surah-progress-fill').style.width = `${percent}%`;
        document.getElementById('surah-current-time').textContent = formatTime(surahAudio.currentTime);

        if (isPlayingSurah) {
            try {
                localStorage.setItem(LISTENING_KEY, JSON.stringify({
                    index: playlistIndex,
                    time: surahAudio.currentTime,
                }));
            } catch (e) {}
        }
    });

    function updateSurahPlayerUI() {
        const playBtn = document.getElementById('surah-play-btn');
        const stopBtn = document.getElementById('surah-stop-btn');

        stopBtn.classList.toggle('hidden', playerEl.classList.contains('hidden'));

        playBtn.innerHTML = isPlayingSurah
            ? '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>'
            : '<svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>';
    }

    function formatTime(seconds) {
        if (!seconds || isNaN(seconds)) return '0:00';
        const mins = Math.floor(seconds / 60);
        const secs = Math.floor(seconds % 60);
        return `${mins}:${secs.toString().padStart(2, '0')}`;
    }
});
</script>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const panel = document.getElementById('tasmee-panel');
    const openBtn = document.getElementById('tasmee-open');
    if (!panel || !openBtn) return;

    const AYAHS = @json($tasmeeAyahs);
    const SURAH_NAME = @json($surah->name_ar);
    const SURAH_NUMBER = @json($surah->number);
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;

    const wordsEl = document.getElementById('tasmee-words');
    const heardEl = document.getElementById('tasmee-heard');
    const counterEl = document.getElementById('tasmee-counter');
    const progressEl = document.getElementById('tasmee-progress');
    const alertEl = document.getElementById('tasmee-alert');
    const successEl = document.getElementById('tasmee-success');
    const nextSurahBtn = document.getElementById('tasmee-next-surah');
    const micBtn = document.getElementById('tasmee-mic');
    const nextBtn = document.getElementById('tasmee-next');
    const retryBtn = document.getElementById('tasmee-retry');
    const prevBtn = document.getElementById('tasmee-prev');
    const singleView = document.getElementById('tasmee-single-view');
    const mushafView = document.getElementById('tasmee-mushaf-view');
    const mushafEl = document.getElementById('tasmee-mushaf');
    const modeSingleBtn = document.getElementById('tasmee-mode-single');
    const modeSurahBtn = document.getElementById('tasmee-mode-surah');
    const gotoSelect = document.getElementById('tasmee-goto');
    const pagePrevBtn = document.getElementById('tasmee-page-prev');
    const pageNextBtn = document.getElementById('tasmee-page-next');
    const pageLabel = document.getElementById('tasmee-page-label');
    const pageCounter = document.getElementById('tasmee-page-counter');

    const tasmeeAudio = new Audio();

    const DISCONNECTED = ['الم', 'المص', 'المر', 'كهيعص', 'طه', 'طسم', 'طس', 'يس', 'ص', 'حم', 'عسق', 'حمعسق', 'ق', 'ن'];

    let mode = 'single';
    let idx = 0;
    let flat = [];
    let ayahStart = [];
    let mushafBlocks = [];
    let pageGroups = [];
    let pageAyahStart = {};
    let pageIndex = 0;
    let pageFirstAyah = 0;
    let pageLastAyah = 0;
    let pointer = 0;
    let mistakes = 0;
    let finished = false;
    let listening = false;
    let recognition = null;
    let alertTimer = null;
    let savedRevealed = {};
    let doneAyahs = new Set();
    let interimConsumed = new Map();
    let lastMistakeWord = { word: '', at: 0 };
    let restartTimer = null;
    let restartFailures = 0;
    let silentRestarts = 0;
    let lastSeenHeardAt = 0;
    let lastHeardAt = Date.now();
    let microphoneCheck = null;

    if (!SR) {
        const box = document.getElementById('tasmee-support');
        box.textContent = 'التسميع الصوتي يحتاج متصفح Chrome (أو Edge) مع اتصال بالإنترنت. يمكنك الاستماع للآية وقراءتها ثم كشف النص للمقارنة.';
        box.classList.remove('hidden');
    }

    function normalizeArabic(input) {
        return (input || '')
            .replace(/[\u0610-\u061A\u064B-\u065F\u0670\u06D6-\u06ED\u0640]/g, '')
            .replace(/[\u0671\u0623\u0625\u0622]/g, '\u0627')
            .replace(/\u0649/g, '\u064A')
            .replace(/\u0629/g, '\u0647')
            .replace(/\u0624/g, '\u0648')
            .replace(/\u0626/g, '\u064A')
            .replace(/\u0621/g, '')
            .replace(/[^\u0621-\u064A\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function levenshtein(a, b) {
        const m = a.length;
        const n = b.length;
        if (!m) return n;
        if (!n) return m;

        let previous = Array.from({ length: n + 1 }, (_, i) => i);

        for (let i = 1; i <= m; i++) {
            const current = [i];
            for (let j = 1; j <= n; j++) {
                current[j] = Math.min(
                    previous[j] + 1,
                    current[j - 1] + 1,
                    previous[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1)
                );
            }
            previous = current;
        }

        return previous[n];
    }

    function skeleton(word) {
        return (word || '').replace(/[اوي]/g, '');
    }

    function isMatch(heard, expected) {
        if (!heard || !expected) return false;
        if (heard === expected) return true;
        if (expected.length < 3) return false;
        const allowed = expected.length >= 6 ? 2 : 1;

        if (levenshtein(heard, expected) <= allowed) return true;

        // نفس الكلمة بلا حروف المدّ: «مالك» ↔ «ملك»، «سليمان» ↔ «سليمن»
        if (expected.length >= 4) {
            const heardRoot = skeleton(heard);
            const expectedRoot = skeleton(expected);

            if (heardRoot && heardRoot === expectedRoot) return true;
            if (heardRoot.length >= 4 && levenshtein(heardRoot, expectedRoot) <= 1) return true;
        }

        return false;
    }

    function hideAlert() {
        alertEl.classList.add('hidden');
    }

    function showAlert(message) {
        alertEl.textContent = message;
        alertEl.classList.remove('hidden');
        clearTimeout(alertTimer);
        alertTimer = setTimeout(hideAlert, 4500);
    }

    function toArabicDigits(value) {
        return String(value).replace(/\d/g, d => '٠١٢٣٤٥٦٧٨٩'[d]);
    }

    function splitWords(text) {
        return (text || '').trim().split(/\s+/).filter(Boolean);
    }

    function progressKey() {
        return `rosookh.tasmee.${SURAH_NUMBER}`;
    }

    let saveTimer = null;

    // الحفظ في التخزين المحلي عملية متزامنة: نؤجلها قليلاً حتى لا تتكرر مع كل كلمة
    function scheduleSaveProgress() {
        if (saveTimer) return;

        saveTimer = setTimeout(() => {
            saveTimer = null;
            saveProgress();
        }, 400);
    }

    function saveProgress() {
        if (saveTimer) {
            clearTimeout(saveTimer);
            saveTimer = null;
        }

        const snapshot = {
            ayah: idx,
            mode,
            revealed: savedRevealed,
            done: Array.from(doneAyahs),
            at: Date.now(),
        };

        try {
            localStorage.setItem(progressKey(), JSON.stringify(snapshot));
        } catch (error) {
            // تجاهل
        }

        window.rosookhTasmeeSync?.save({ progress: snapshot });
    }

    function loadProgress() {
        try {
            const raw = localStorage.getItem(progressKey());
            if (!raw) return null;

            const saved = JSON.parse(raw);

            savedRevealed = saved?.revealed && typeof saved.revealed === 'object' ? saved.revealed : {};
            doneAyahs = new Set(Array.isArray(saved?.done) ? saved.done : []);

            return typeof saved?.ayah === 'number' && saved.ayah >= 0 && saved.ayah < AYAHS.length ? saved : null;
        } catch (error) {
            return null;
        }
    }

    // تقدّم التسميع المحفوظ على الحساب (من متصفح آخر) يحلّ محل محفوظ هذا المتصفح إن كان أحدث
    function mergeRemoteProgress(payload) {
        const remote = payload?.progress;
        if (!remote) return payload;

        let local = null;

        try {
            local = JSON.parse(localStorage.getItem(progressKey()) || 'null');
        } catch (error) {
            local = null;
        }

        if (!local || (remote.at || 0) > (local.at || 0)) {
            try {
                localStorage.setItem(progressKey(), JSON.stringify(remote));
            } catch (error) {
                // تجاهل
            }
        }

        return payload;
    }

    window.rosookhTasmeeSync?.load().then(mergeRemoteProgress);

    // حفظ عدد الكلمات التي سمّعها في الآية حتى تبقى ظاهرة عند الرجوع
    function rememberReveal(index) {
        const entry = flat[index];
        if (!entry) return;

        // نعدّ كلمات الآية نفسها فقط (قبل الكلمة وبعدها) بدل مسح كل كلمات الصفحة
        let count = 0;

        for (let i = index; i >= 0 && flat[i].ayahIndex === entry.ayahIndex; i--) {
            if (flat[i].span.classList.contains('is-ok')) count++;
        }
        for (let i = index + 1; i < flat.length && flat[i].ayahIndex === entry.ayahIndex; i++) {
            if (flat[i].span.classList.contains('is-ok')) count++;
        }

        if (count > Number(savedRevealed[entry.ayahIndex] || 0)) {
            savedRevealed[entry.ayahIndex] = count;
            scheduleSaveProgress();
        }
    }

    // إعادة التسميع من جديد: نمسح المحفوظ للآية، أو لكل آيات الصفحة في وضع المصحف
    function resetCurrentAyah() {
        if (mode === 'surah') {
            buildPageGroups();
            const group = pageGroups[pageIndex];
            if (!group) return;

            group.ayahs.forEach(aIdx => {
                delete savedRevealed[aIdx];
                doneAyahs.delete(aIdx);
            });

            saveProgress();
            return;
        }

        delete savedRevealed[idx];
        doneAyahs.delete(idx);
        saveProgress();
    }

    function updateCounter() {
        if (mode === 'surah') {
            const current = flat[pointer];
            const ayahNumber = current ? current.ayahIndex + 1 : AYAHS.length;
            counterEl.textContent = `${SURAH_NAME} • الآية ${toArabicDigits(ayahNumber)} من ${toArabicDigits(AYAHS.length)}`;
        } else {
            counterEl.textContent = `آية ${toArabicDigits(idx + 1)} من ${toArabicDigits(AYAHS.length)}`;
        }
    }

    function resetStatus(message) {
        heardEl.textContent = message || 'اضغط «ابدأ التسميع» واتلُ الآية بصوت واضح';
        successEl.classList.add('hidden');
        nextSurahBtn?.classList.add('hidden');
        nextBtn.classList.remove('ring-2', 'ring-rosookh-primary');
        hideAlert();
    }

    function buildSingle() {
        const ayah = AYAHS[idx];
        if (!ayah) return;

        pointer = 0;
        mistakes = 0;
        finished = false;
        wordsEl.innerHTML = '';
        flat = [];

        splitWords(ayah.text).forEach(token => {
            const span = document.createElement('span');
            span.className = 'tasmee-word is-hidden';
            span.textContent = token;
            wordsEl.appendChild(span);

            const normalized = normalizeArabic(token);
            if (normalized && !DISCONNECTED.includes(normalized)) {
                flat.push({ span, norm: normalized, ayahIndex: idx });
            } else {
                span.classList.remove('is-hidden');
                span.classList.add('is-ok');
            }
        });

        updateCounter();
        gotoSelect.value = String(idx);
        progressEl.style.width = `${(idx / AYAHS.length) * 100}%`;
        resetStatus();

        // إعادة إظهار ما سمّعه سابقاً في هذه الآية
        const savedCount = Math.min(Number(savedRevealed[idx] || 0), flat.length);
        for (let i = 0; i < savedCount; i++) {
            flat[i].span.classList.remove('is-hidden', 'is-bad');
            flat[i].span.classList.add('is-ok');
        }
        pointer = savedCount;

        if (flat.length > 0 && savedCount >= flat.length) {
            finished = true;
            successEl.textContent = 'سمّعت هذه الآية سابقاً كاملة ✅ — انتقل للآية التالية أو اضغط «إعادة المحاولة» لتسميعها من جديد.';
            successEl.classList.remove('hidden');
            nextBtn.classList.add('ring-2', 'ring-rosookh-primary');
        }

        saveProgress();

        // آية مكوّنة من حروف مقطعة فقط (يس، الم، حم...) — لا تُقيَّم صوتياً
        if (flat.length === 0) {
            finished = true;
            progressEl.style.width = `${((idx + 1) / AYAHS.length) * 100}%`;
            successEl.textContent = 'هذه الآية حروف مقطعة ولا تُقيَّم صوتياً — انتقل للآية التالية.';
            successEl.classList.remove('hidden');
            nextBtn.classList.add('ring-2', 'ring-rosookh-primary');
        }
    }

    function buildPageGroups() {
        if (pageGroups.length) return;

        AYAHS.forEach((ayah, i) => {
            const last = pageGroups[pageGroups.length - 1];

            if (!last || last.page !== ayah.page) {
                pageGroups.push({ page: ayah.page, ayahs: [i] });
            } else {
                last.ayahs.push(i);
            }
        });
    }

    function pageOfAyah(aIdx) {
        buildPageGroups();

        return pageGroups.findIndex(group => group.ayahs.includes(aIdx));
    }

    // صفحة مصحف واحدة في كل مرة: أخف وأسرع وأقرب لترتيب المصحف
    function renderMushafPage(pIndex, startAyah) {
        buildPageGroups();

        pageIndex = Math.max(0, Math.min(pageGroups.length - 1, pIndex));
        const group = pageGroups[pageIndex];
        if (!group) return;

        mushafEl.innerHTML = '';
        flat = [];
        pageAyahStart = {};
        mushafBlocks = [];

        group.ayahs.forEach(aIdx => {
            const ayah = AYAHS[aIdx];
            pageAyahStart[aIdx] = flat.length;

            const block = document.createElement('span');
            block.className = 'tasmee-mushaf-ayah';
            block.dataset.ayahIndex = aIdx;
            mushafEl.appendChild(block);

            splitWords(ayah.text).forEach(token => {
                const span = document.createElement('span');
                span.className = 'tasmee-word is-hidden';
                span.textContent = token;
                block.appendChild(span);
                block.appendChild(document.createTextNode(' '));

                const normalized = normalizeArabic(token);
                if (normalized && !DISCONNECTED.includes(normalized)) {
                    flat.push({ span, norm: normalized, ayahIndex: aIdx });
                } else {
                    span.classList.remove('is-hidden');
                    span.classList.add('is-ok');
                }
            });

            // إظهار ما سمّعه سابقاً في هذه الآية داخل المصحف
            const savedHere = Math.min(Number(savedRevealed[aIdx] || 0), flat.length - pageAyahStart[aIdx]);
            for (let i = 0; i < savedHere; i++) {
                const entry = flat[pageAyahStart[aIdx] + i];
                entry.span.classList.remove('is-hidden', 'is-bad');
                entry.span.classList.add('is-ok');
            }

            const number = document.createElement('span');
            number.className = 'mushaf-number';
            number.textContent = toArabicDigits(ayah.number);
            block.appendChild(number);
            block.appendChild(document.createTextNode(' '));

            mushafBlocks.push(block);
        });

        pageFirstAyah = group.ayahs[0];
        pageLastAyah = group.ayahs[group.ayahs.length - 1];
        idx = typeof startAyah === 'number' ? startAyah : pageFirstAyah;
        pointer = 0;
        while (pointer < flat.length && flat[pointer].span.classList.contains('is-ok')) pointer++;
        finished = false;

        pageLabel.textContent = `صفحة ${toArabicDigits(group.page)} • الآيات ${toArabicDigits(AYAHS[pageFirstAyah].number)}–${toArabicDigits(AYAHS[pageLastAyah].number)}`;
        pageCounter.textContent = `صفحة ${toArabicDigits(pageIndex + 1)} من ${toArabicDigits(pageGroups.length)}`;
        pagePrevBtn.disabled = pageIndex === 0;
        pageNextBtn.disabled = pageIndex === pageGroups.length - 1;

        updateCounter();
        gotoSelect.value = String(idx);
        syncMushafPosition(false);
    }

    function syncMushafPosition(scroll) {
        const current = flat[pointer];
        const currentAyah = current ? current.ayahIndex : pageLastAyah;
        idx = currentAyah;

        mushafBlocks.forEach(block => {
            const isCurrent = Number(block.dataset.ayahIndex) === currentAyah && pointer < flat.length;
            block.classList.toggle('is-current', isCurrent);

            if (isCurrent && scroll) {
                block.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        updateCounter();
        progressEl.style.width = `${(currentAyah / Math.max(1, AYAHS.length - 1)) * 100}%`;
        gotoSelect.value = String(currentAyah);
        scheduleSaveProgress();
    }

    function renderAyah() {
        if (mode === 'surah') {
            mistakes = 0;
            finished = false;
            resetStatus();
            renderMushafPage(pageOfAyah(idx), idx);
            return;
        }

        buildSingle();
    }

    function goToAyah(aIdx, scroll) {
        idx = Math.max(0, Math.min(AYAHS.length - 1, aIdx));
        stopListening();
        tasmeeAudio.pause();

        if (mode === 'surah') {
            mistakes = 0;
            finished = false;
            resetStatus();
            renderMushafPage(pageOfAyah(idx), idx);
            return;
        }

        buildSingle();
    }

    function goToPage(pIndex) {
        buildPageGroups();

        const target = Math.max(0, Math.min(pageGroups.length - 1, pIndex));
        stopListening();
        tasmeeAudio.pause();
        mistakes = 0;
        finished = false;
        resetStatus();
        renderMushafPage(target, pageGroups[target].ayahs[0]);
    }

    function updateModeUI() {
        const isSurah = mode === 'surah';
        singleView.classList.toggle('hidden', isSurah);
        mushafView.classList.toggle('hidden', !isSurah);
        modeSingleBtn.classList.toggle('is-active', !isSurah);
        modeSurahBtn.classList.toggle('is-active', isSurah);
        modeSingleBtn.setAttribute('aria-pressed', String(!isSurah));
        modeSurahBtn.setAttribute('aria-pressed', String(isSurah));

        if (retryBtn) {
            retryBtn.textContent = isSurah ? 'إعادة الصفحة' : 'إعادة المحاولة';
        }
    }

    function setMode(newMode) {
        if (mode === newMode) return;
        stopListening();
        tasmeeAudio.pause();

        if (newMode === 'surah') {
            const current = flat[pointer];
            if (current) idx = current.ayahIndex;
            mode = 'surah';
            mistakes = 0;
            finished = false;
            resetStatus();
            updateModeUI();
            renderMushafPage(pageOfAyah(idx), idx);
            return;
        }

        mode = 'single';
        updateModeUI();
        buildSingle();
    }

    function revealWord(index) {
        const el = flat[index];
        if (!el) return;
        el.span.classList.remove('is-hidden', 'is-bad');
        el.span.classList.add('is-ok');
        rememberReveal(index);
    }

    function flashWrongWord(index) {
        const el = flat[index];
        if (!el) return;
        el.span.classList.remove('is-hidden');
        el.span.classList.add('is-bad');

        // "يمحي الكلمة الغلط": تُحذف المحاولة الخاطئة بعد التحذير ليعيدها المتعلم
        setTimeout(() => {
            if (pointer <= index) {
                el.span.classList.remove('is-bad');
                el.span.classList.add('is-hidden');
            }
        }, 1400);
    }

    function completeAyah() {
        if (finished) return;
        finished = true;
        stopListening();

        if (mode === 'surah') {
            progressEl.style.width = '100%';
            syncMushafPosition(true);
            successEl.textContent = mistakes === 0
                ? `ما شاء الله! أتممت تسميع ${SURAH_NAME} بدون أخطاء 🎉`
                : `أتممت تسميع ${SURAH_NAME}، وكانت فيها ${toArabicDigits(mistakes)} محاولة غير صحيحة.`;
            successEl.classList.remove('hidden');
            nextSurahBtn?.classList.remove('hidden');
            return;
        }

        savedRevealed[idx] = flat.length;
        doneAyahs.add(idx);
        saveProgress();

        successEl.textContent = mistakes === 0
            ? 'ما شاء الله! أتممت الآية بدون أخطاء 🎉'
            : `أتممت الآية، وكانت فيها ${mistakes} محاولة غير صحيحة. أعدها لتثبيتها.`;
        successEl.classList.remove('hidden');
        progressEl.style.width = `${((idx + 1) / AYAHS.length) * 100}%`;
        nextBtn.classList.add('ring-2', 'ring-rosookh-primary');
    }

    const LOOKAHEAD = 6;

    // كلمات كتبها المتعرّف بشكل مختلف أو تخطّاها: نكشفها ونكمل بدل ما يتعلّق التسميع
    function skipWordsTo(index) {
        for (let i = pointer; i < index; i++) {
            flat[i]?.span.classList.remove('is-hidden', 'is-bad');
        }

        pointer = index;
    }

    function consumeWords(heardWords) {
        let processed = 0;

        for (const word of heardWords) {
            processed++;
            if (finished || pointer >= flat.length) break;

            if (isMatch(word, flat[pointer].norm)) {
                revealWord(pointer);
                pointer++;
                lastMistakeWord = { word: '', at: 0 };

                if (mode === 'surah') {
                    const nextWord = flat[pointer];
                    syncMushafPosition(Boolean(nextWord) && nextWord.ayahIndex !== flat[pointer - 1].ayahIndex);
                }
            } else if (pointer > 0 && isMatch(word, flat[pointer - 1].norm)) {
                // تكرار للكلمة السابقة — نتجاهله
                continue;
            } else {
                // ربما تخطّى المتعرّف كلمة أو كتبها بعيداً عن الصواب: نبحث عنها في الكلمات القليلة التالية
                let jump = 0;

                for (let k = 1; k <= LOOKAHEAD && pointer + k < flat.length; k++) {
                    if (isMatch(word, flat[pointer + k].norm)) {
                        jump = k;
                        break;
                    }
                }

                if (jump > 0) {
                    mistakes++;
                    skipWordsTo(pointer + jump);
                    revealWord(pointer);
                    pointer++;
                    lastMistakeWord = { word: '', at: 0 };

                    if (mode === 'surah') {
                        const nextWord = flat[pointer];
                        syncMushafPosition(Boolean(nextWord) && nextWord.ayahIndex !== flat[pointer - 1].ayahIndex);
                    }
                } else {
                    const now = Date.now();

                    if (lastMistakeWord.word !== word || now - lastMistakeWord.at > 3000) {
                        mistakes++;
                        lastMistakeWord = { word, at: now };
                        showAlert(`لم نطابق «${word}» — أكمل التسميع، وإذا توقّف التقدّم أعد الكلمة المظللة بالأحمر.`);
                    }

                    flashWrongWord(pointer);
                    // لا نتوقف عن الاستماع: بقية كلامك قد يطابق ما بعدها
                }
            }

            if (pointer >= flat.length) {
                if (mode === 'surah' && pageIndex < pageGroups.length - 1) {
                    // أتم الصفحة: ينتقل تلقائياً للصفحة التالية في المصحف
                    const nextGroup = pageGroups[pageIndex + 1];
                    mistakes = 0;
                    renderMushafPage(pageIndex + 1, nextGroup.ayahs[0]);
                    successEl.textContent = 'أتممت الصفحة — تابع في الصفحة التالية.';
                    successEl.classList.remove('hidden');
                } else {
                    completeAyah();
                }
                break;
            }
        }

        return processed;
    }

    function consumeTranscript(text) {
        return consumeWords(normalizeArabic(text).split(' ').filter(Boolean));
    }

    function startListening() {
        if (!SR) {
            showAlert('متصفحك لا يدعم التسميع الصوتي. استخدم Chrome أو Edge.');
            return;
        }

        if (listening) return;
        listening = true;
        restartFailures = 0;
        lastMistakeWord = { word: '', at: 0 };

        micBtn.textContent = 'إيقاف الاستماع';
        micBtn.classList.add('bg-rosookh-blush');

        // مهم على أندرويد: المحرك لازم يبدأ داخل ضغطة الزر نفسها، بلا انتظار.
        // لو انتظرنا إذن المايك ثم بدأنا، يفتح كروم جلسة فاضية ما تلقط ولا كلمة.
        bootRecognition();

    }

    // كروم يقطع الجلسة بعد صمت ويعيد ترقيم النتائج من الصفر؛ نبدأ كل محاولة
    // بمحرّك جديد وعدّاد صفري حتى لا يتوقف الالتقاط بصمت والواجهة تقول «أنا أسمعك».
    function bootRecognition() {
        if (!listening || finished) return;

        interimConsumed = new Map();
        lastHeardAt = Date.now();
        clearTimeout(restartTimer);
        restartTimer = null;

        if (recognition) {
            try {
                recognition.onend = null;
                recognition.abort();
            } catch (error) {
                // تجاهل
            }
        }

        const engine = new SR();
        recognition = engine;
        // العربية العامة تعمل على Android Chrome بشكل أوسع من ar-SA
        // الذي قد يبدأ جلسة صامتة بلا نتائج على بعض الأجهزة.
        engine.lang = 'ar';
        engine.continuous = true;
        engine.interimResults = true;
        engine.maxAlternatives = 1;

        // لو ما بدأ الالتقاط على هذا المتصفح نوقف ونقول السبب بدل زر يبدو ميتاً
        let started = false;
        const startGuard = window.setTimeout(() => {
            if (recognition !== engine || started) return;
            showAlert('ما قدرنا نبدأ التعرّف الصوتي على هذا المتصفح — افتح الموقع في Chrome، أو اسمح بالمايك من علامة القفل بجانب العنوان.');
            stopListening();
        }, 8000);

        engine.onstart = () => {
            if (recognition !== engine) return;

            started = true;
            window.clearTimeout(startGuard);

            // كل جلسة استماع ترقّم نتائجها من جديد — نبدأ العد من الصفر حتى لا تُتجاهل أول الكلمات
            interimConsumed = new Map();
            lastHeardAt = Date.now();
            restartFailures = 0;

            micBtn.textContent = 'إيقاف الاستماع';
            micBtn.classList.add('bg-rosookh-blush');
            heardEl.textContent = 'أنا أسمعك… اتلُ الآية';
        };

        engine.onresult = (event) => {
            if (recognition !== engine) return;

            lastHeardAt = Date.now();

            let interim = '';

            for (let i = event.resultIndex; i < event.results.length; i++) {
                const result = event.results[i];
                const transcript = result[0].transcript;
                const words = normalizeArabic(transcript).split(' ').filter(Boolean);
                const already = interimConsumed.get(i) || 0;

                // المطابقة تجري حتى على النتائج المؤقتة لتظهر الكلمة لحظة نطقها
                if (!finished && words.length > already) {
                    const processed = consumeWords(words.slice(already));
                    interimConsumed.set(i, already + processed);
                }

                if (result.isFinal) {
                    interimConsumed.delete(i);
                } else {
                    interim += transcript + ' ';
                }
            }

            window.__tasmeeNoSpeech = 0;

            if (interim.trim() && !finished) {
                heardEl.textContent = 'سمعت: ' + interim.trim();
            }
        };

        recognition.onerror = (event) => {
            if (event.error === 'aborted') return;

            // «لا كلام»: الجلسة فاضية — نوضّح السبب بدل صمت كامل
            if (event.error === 'no-speech') {
                window.__tasmeeNoSpeech = (window.__tasmeeNoSpeech || 0) + 1;

                if (window.__tasmeeNoSpeech === 2) {
                    showAlert('المايك شغّال بس ما وصلنا صوت واضح — قرّب الجهاز، تكلم أعلى، وتأكد أن المايك مش مكتوم.');
                }

                return;
            }

            if (event.error === 'not-allowed' || event.error === 'service-not-allowed' || event.error === 'audio-capture') {
                showAlert('لم يُسمح بالوصول إلى الميكروفون. اسمح به من أيقونة القفل في شريط العنوان.');
                stopListening();
            } else if (event.error === 'network') {
                showAlert('خدمة التعرف على الصوت غير متاحة. تأكد من الاتصال بالإنترنت واستخدم Chrome.');
                stopListening();
            } else {
                showAlert(`تعذر التقاط الصوت (${event.error}). جرّب إيقاف المايك من أي تطبيق آخر ثم أعد المحاولة.`);
                stopListening();
            }
        };

        engine.onend = () => {
            if (recognition !== engine) return;

            recognition = null;

            if (!listening || finished) return;

            scheduleRecognitionRestart();
        };

        try {
            engine.start();
        } catch (error) {
            scheduleRecognitionRestart();
        }
    }

    // ===== خدمة رسوخ البديلة (تفريغ على السيرفر) =====
    // حين لا ترجع خدمة التعرّف في المتصفح أي كلمة، يسجّل /js/tasmee-server.js مقاطع
    // قصيرة ويرسلها إلى السيرفر ليُفرَّغها، ونكمل بنفس consumeTranscript.
    var srvActive = false;

    function serverText(text) {
        if (!listening) return;

        consumeTranscript(text);

        if (heardEl) heardEl.textContent = 'التسميع يعمل الآن عبر خدمة رسوخ — تابع التلاوة.';
    }

    function startServerFallback() {
        if (srvActive || !listening) return false;
        if (!window.TasmeeServer || !window.TasmeeServer.supported()) return false;

        srvActive = true;

        if (recognition) {
            try {
                recognition.onend = null;
                recognition.abort();
            } catch (error) {}
            recognition = null;
        }

        clearTimeout(restartTimer);
        restartTimer = null;

        if (heardEl) {
            heardEl.textContent = 'خدمة التعرّف في متصفحك ما رجعت كلمات — أسمعك الآن عبر خدمة رسوخ البديلة…';
        }

        window.TasmeeServer.start({
            url: @json(route('api.tasmee.stt')),
            csrf: (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
            chunkSeconds: 2,
firstChunkSeconds: 1.2,
            onText: serverText,
            onFail: function (status, data) {
                var code = data && data.code ? data.code : '';

                srvActive = false;

                if (code === 'mic_blocked') {
                    showAlert('لم نتمكن من فتح المايك — اسمح به من أيقونة القفل في المتصفح.');
                } else if (status === 503 || code === 'not_configured') {
                    showAlert('خدمة التعرّف في متصفحك ما تعمل، والخدمة البديلة غير مُفعّلة على السيرفر بعد.');
                } else {
                    showAlert('تعذّر تفريغ الصوت من الخدمة البديلة — أعد المحاولة.');
                }

                stopListening();
            },
        }).then(function (started) {
            if (started) return;

            srvActive = false;
            showAlert('لم نتمكن من فتح المايك — اسمح به من أيقونة القفل في المتصفح.');
            stopListening();
        });

        return true;
    }

    function scheduleRecognitionRestart() {
        if (!listening || finished) return;

        restartFailures++;

        if (restartFailures > 8) {
            stopListening();
            showAlert('انقطع الاتصال بالميكروفون — اضغط «ابدأ التسميع» من جديد.');

            return;
        }

        clearTimeout(restartTimer);
        restartTimer = setTimeout(bootRecognition, Math.min(1500, 250 * restartFailures));
    }

    // حماية: أحياناً تبقى جلسة الاستماع مفتوحة بدون أي نتيجة — نعيد تشغيلها بدل أن تعلّق.
    setInterval(() => {
        if (!listening || finished || !recognition) return;

        if (lastHeardAt !== lastSeenHeardAt) {
            lastSeenHeardAt = lastHeardAt;
            silentRestarts = 0;

            return;
        }

        if (Date.now() - lastHeardAt > 5000) {
            // خدمة المتصفح ما رجعت كلمة: نتحوّل إلى خدمة رسوخ البديلة بدل الدوران بلا نتيجة
            if (startServerFallback()) return;

            silentRestarts += 1;

            // ما يظل يعيد المحاولة بصمت للأبد: بعد محاولتين نوضّح السبب
            if (silentRestarts >= 2) {
                stopListening();
                showAlert('المايك شغّال لكن ما وصلنا أي كلام — تأكدي أن الموقع يسمح بالمايك، أو جرّبي زر «سمّع بصوتك» فوق الآيات، أو افتحي الموقع في كروم محدّث.');

                return;
            }

            bootRecognition();
        }
    }, 4000);

    function stopListening() {
        listening = false;
        srvActive = false;

        if (window.TasmeeServer) window.TasmeeServer.stop();

        clearTimeout(restartTimer);
        restartTimer = null;

        if (recognition) {
            try {
                recognition.onend = null;
                recognition.stop();
                recognition.abort();
            } catch (error) {
                // تجاهل
            }
            recognition = null;
        }

        micBtn.textContent = 'ابدأ التسميع';
        micBtn.classList.remove('bg-rosookh-blush');
    }

    function openPanel(startIndex) {
        const saved = loadProgress();

        idx = saved ? saved.ayah : Math.max(0, Math.min(AYAHS.length - 1, startIndex || 0));
        window.rosookhStopAudio?.();
        mode = saved?.mode === 'surah' ? 'surah' : 'single';
        updateModeUI();
        panel.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        renderAyah();

        const savedAyahs = Object.keys(savedRevealed).filter(key => Number(savedRevealed[key]) > 0).length;

        if (savedAyahs > 0) {
            heardEl.textContent = `سمّعت ${toArabicDigits(savedAyahs)} آية سابقاً — كل ما سمّعته ظاهر أمامك باللون الأخضر، اضغط «ابدأ التسميع» لتكمل من حيث وقفت.`;
        } else if (saved) {
            heardEl.textContent = `تابعت من حيث توقفت: الآية ${toArabicDigits(idx + 1)} — اضغط «ابدأ التسميع» للمتابعة.`;
        }

        // إخفاء نص الآيات في الصفحة حتى لا تُقرأ من الشاشة
        document.querySelectorAll('.ayah-item .quran-text').forEach(el => {
            el.classList.add('blur-sm', 'select-none');
        });
    }

    function closePanel() {
        stopListening();
        tasmeeAudio.pause();
        panel.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        document.querySelectorAll('.ayah-item .quran-text').forEach(el => {
            el.classList.remove('blur-sm', 'select-none');
        });
    }

    // ننتظر محفوظ الحساب قبل فتح اللوحة: حتى لو كان محفوظ هذا المتصفح قديماً
    // نعرض الأحدث من متصفح آخر، ولا نكتب فوقه بحالة قديمة.
    openBtn.addEventListener('click', () => {
        const ready = window.rosookhTasmeeSync?.load();
        (ready || Promise.resolve()).then(payload => {
            mergeRemoteProgress(payload);
            openPanel(0);
        });
    });
    document.getElementById('tasmee-close').addEventListener('click', closePanel);

    AYAHS.forEach((ayah, i) => {
        const option = document.createElement('option');
        option.value = String(i);
        option.textContent = `الآية ${toArabicDigits(ayah.number)}`;
        gotoSelect.appendChild(option);
    });

    modeSingleBtn.addEventListener('click', () => setMode('single'));
    modeSurahBtn.addEventListener('click', () => setMode('surah'));

    gotoSelect.addEventListener('change', () => {
        const value = parseInt(gotoSelect.value, 10);
        if (Number.isNaN(value)) return;
        goToAyah(value, true);
    });

    pagePrevBtn.addEventListener('click', () => goToPage(pageIndex - 1));
    pageNextBtn.addEventListener('click', () => goToPage(pageIndex + 1));

    document.getElementById('tasmee-restart').addEventListener('click', () => {
        goToAyah(0, true);
    });

    micBtn.addEventListener('click', () => {
        if (window.rosookhLibraryTilawa) {
            if (window.tilawaLibraryIsRunning?.()) window.tilawaLibraryStop?.();
            else window.tilawaLibraryStart?.();
            return;
        }

        if (listening) {
            stopListening();
            heardEl.textContent = 'تم إيقاف الاستماع';
            return;
        }

        if (finished) {
            resetCurrentAyah();
            renderAyah();
        }

        window.rosookhStopAudio?.();
        micBtn.textContent = 'نجهّز المايك…';
        startListening();
    });

    retryBtn.addEventListener('click', () => {
        stopListening();
        resetCurrentAyah();

        // في وضع المصحف نبدأ الصفحة من أولها بدل أن يبقى النص مكشوفاً
        if (mode === 'surah') {
            buildPageGroups();
            const group = pageGroups[pageIndex];
            mistakes = 0;
            finished = false;
            resetStatus('أعدنا الصفحة من أولها — اضغط «ابدأ التسميع» واتلُ من جديد.');
            renderMushafPage(pageIndex, group ? group.ayahs[0] : idx);
            return;
        }

        renderAyah();
    });

    const tasmeeListenBtn = document.getElementById('tasmee-listen');
    let tasmeePlaying = false;

    function setTasmeeListenState(playing) {
        tasmeePlaying = playing;
        tasmeeListenBtn.textContent = playing ? 'إيقاف الاستماع' : 'استمع للآية';
        tasmeeListenBtn.setAttribute('aria-label', playing ? 'إيقاف استماع الآية' : 'استمع للآية');
    }

    tasmeeAudio.addEventListener('pause', () => setTasmeeListenState(false));
    tasmeeAudio.addEventListener('ended', () => setTasmeeListenState(false));

    tasmeeListenBtn.addEventListener('click', async () => {
        // الضغط أثناء التشغيل يوقف الصوت فوراً
        if (tasmeePlaying) {
            tasmeeAudio.pause();
            tasmeeAudio.currentTime = 0;
            return;
        }

        const reciter = document.getElementById('reciter-select')?.value || '';
        const ayah = AYAHS[idx];
        if (!ayah) return;

        window.rosookhStopAudio?.();

        try {
            const response = await fetch(`/api/quran/audio/${ayah.id}/${reciter}`);
            const data = await response.json();
            const url = data?.url || data?.file_path;

            if (url) {
                tasmeeAudio.src = url;
                await tasmeeAudio.play();
                setTasmeeListenState(true);
            } else {
                showAlert('لا يتوفر صوت لهذه الآية بهذه التلاوة.');
            }
        } catch (error) {
            showAlert('تعذر تشغيل الصوت، تحقق من الاتصال بالإنترنت.');
        }
    });

    prevBtn.addEventListener('click', () => {
        goToAyah(idx - 1, true);
    });

    nextBtn.addEventListener('click', () => {
        stopListening();
        tasmeeAudio.pause();

        if (idx >= AYAHS.length - 1) {
            if (mode === 'surah') {
                completeAyah();
                return;
            }

            wordsEl.innerHTML = '';
            counterEl.textContent = 'أتممت السورة';
            progressEl.style.width = '100%';
            heardEl.textContent = `بارك الله فيك! أتممت تسميع ${SURAH_NAME} كاملة`;
            successEl.textContent = 'يمكنك إغلاق التسميع أو إعادة أي آية من زر «الآية السابقة».';
            successEl.classList.remove('hidden');
            nextSurahBtn?.classList.remove('hidden');
            finished = true;
            return;
        }

        goToAyah(idx + 1, true);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.classList.contains('hidden')) {
            closePanel();
        }
    });
});
</script>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const SURAH_NUMBER = {{ $surah->number }};
    const TOTAL_AYAHS = {{ $ayahs->count() }};
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    const storageKey = `rosookh.tasmee.inline.${SURAH_NUMBER}`;
    const DISCONNECTED = ['الم', 'المص', 'المر', 'كهيعص', 'طه', 'طسم', 'طس', 'يس', 'ص', 'حم', 'عسق', 'حمعسق', 'ق', 'ن'];

    const items = Array.from(document.querySelectorAll('#ayahs-container .ayah-item'));
    const micBtn = document.getElementById('inline-mic');
    const micLabel = document.getElementById('inline-mic-label');
    const hintBtn = document.getElementById('inline-hint');
    const restartBtn = document.getElementById('inline-restart');
    const counterEl = document.getElementById('inline-counter');
    const heardEl = document.getElementById('inline-heard');
    const alertEl = document.getElementById('inline-alert');
    const supportEl = document.getElementById('inline-support');

    if (!micBtn || !items.length) return;

    const itemByNumber = {};
    const words = [];

    items.forEach(item => {
        const number = Number(item.dataset.ayah);
        itemByNumber[number] = item;

        item.querySelectorAll('.ayah-word').forEach(span => {
            const norm = normalizeArabic(span.textContent);
            if (norm && !DISCONNECTED.includes(norm)) {
                words.push({ span, norm, number });
            }
        });
    });

    if (!words.length) return;

    let pointer = 0;
    let listening = false;
    let recognition = null;
    let attemptForWord = 0;
    let hintTimer = null;
    let alertTimer = null;
    let activeNumber = null;
    let interimConsumed = new Map();
    let restartTimer = null;
    let restartFailures = 0;
    let silentRestarts = 0;
    let lastSeenHeardAt = 0;
    let lastHeardAt = Date.now();
    let microphoneCheck = null;
    const doneSet = new Set();

    function normalizeArabic(input) {
        return (input || '')
            .replace(/[\u0610-\u061A\u064B-\u065F\u0670\u06D6-\u06ED\u0640]/g, '')
            .replace(/[\u0671\u0623\u0625\u0622]/g, '\u0627')
            .replace(/\u0649/g, '\u064A')
            .replace(/\u0629/g, '\u0647')
            .replace(/\u0624/g, '\u0648')
            .replace(/\u0626/g, '\u064A')
            .replace(/\u0621/g, '')
            .replace(/[^\u0621-\u064A\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function levenshtein(a, b) {
        const m = a.length;
        const n = b.length;
        if (!m) return n;
        if (!n) return m;

        let previous = Array.from({ length: n + 1 }, (_, i) => i);

        for (let i = 1; i <= m; i++) {
            const current = [i];
            for (let j = 1; j <= n; j++) {
                current[j] = Math.min(
                    previous[j] + 1,
                    current[j - 1] + 1,
                    previous[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1)
                );
            }
            previous = current;
        }

        return previous[n];
    }

    function skeleton(word) {
        return (word || '').replace(/[اوي]/g, '');
    }

    function isMatch(heard, expected) {
        if (!heard || !expected) return false;
        if (heard === expected) return true;
        if (expected.length < 3) return false;
        const allowed = expected.length >= 6 ? 2 : 1;

        if (levenshtein(heard, expected) <= allowed) return true;

        // نفس الكلمة بلا حروف المدّ: «مالك» ↔ «ملك»، «سليمان» ↔ «سليمن»
        if (expected.length >= 4) {
            const heardRoot = skeleton(heard);
            const expectedRoot = skeleton(expected);

            if (heardRoot && heardRoot === expectedRoot) return true;
            if (heardRoot.length >= 4 && levenshtein(heardRoot, expectedRoot) <= 1) return true;
        }

        return false;
    }

    function toArabicDigits(value) {
        return String(value).replace(/\d/g, d => '٠١٢٣٤٥٦٧٨٩'[d]);
    }

    function save() {
        const snapshot = { pointer, at: Date.now() };

        try {
            localStorage.setItem(storageKey, JSON.stringify(snapshot));
        } catch (error) {
            // تجاهل
        }

        window.rosookhTasmeeSync?.save({ inline: snapshot });
    }

    function load() {
        try {
            const raw = localStorage.getItem(storageKey);
            if (!raw) return null;
            const saved = JSON.parse(raw);

            return typeof saved?.pointer === 'number' ? saved : null;
        } catch (error) {
            return null;
        }
    }

    function updateStatus() {
        const current = words[Math.min(pointer, words.length - 1)]?.number ?? TOTAL_AYAHS;

        if (pointer === 0) {
            counterEl.textContent = 'سمّع الآيات بالميكروفون — كل كلمة تصيبها تظهر';
        } else if (pointer >= words.length) {
            counterEl.textContent = `أتممت السورة 🎉 · ${toArabicDigits(doneSet.size)} آية`;
        } else {
            counterEl.textContent = `سمّعت ${toArabicDigits(doneSet.size)} من ${toArabicDigits(TOTAL_AYAHS)} آية · تابع من الآية ${toArabicDigits(current)}`;
        }
    }

    function showAlert(message) {
        alertEl.textContent = message;
        alertEl.classList.remove('hidden', 'border-rosookh-leaf/40', 'bg-rosookh-leaf/10', 'text-rosookh-leaf');
        alertEl.classList.add('border-rosookh-blush/50', 'bg-rosookh-blush/10', 'text-rosookh-blush');
        clearTimeout(alertTimer);
        alertTimer = setTimeout(() => alertEl.classList.add('hidden'), 6000);
    }

    function showSuccess(message) {
        alertEl.textContent = message;
        alertEl.classList.remove('hidden', 'border-rosookh-blush/50', 'bg-rosookh-blush/10', 'text-rosookh-blush');
        alertEl.classList.add('border-rosookh-leaf/40', 'bg-rosookh-leaf/10', 'text-rosookh-leaf');
        clearTimeout(alertTimer);
        alertTimer = setTimeout(() => alertEl.classList.add('hidden'), 6000);
    }

    function reveal(span, kind) {
        span.classList.remove('is-tasmee-hidden', 'is-tasmee-bad');
        span.classList.add(kind === 'hint' ? 'is-tasmee-hint' : 'is-tasmee-ok');
    }

    function flashWrong(span) {
        span.classList.remove('is-tasmee-hidden');
        span.classList.add('is-tasmee-bad');
        setTimeout(() => {
            span.classList.remove('is-tasmee-bad');
            if (!span.classList.contains('is-tasmee-ok') && !span.classList.contains('is-tasmee-hint')) {
                span.classList.add('is-tasmee-hidden');
            }
        }, 1600);
    }

    function focusAyah(number) {
        activeNumber = number;
        const item = itemByNumber[number];
        if (!item) return;

        items.forEach(i => i.classList.toggle('is-tasmee-active', i === item));

        item.querySelectorAll('.ayah-word').forEach(span => {
            if (!span.classList.contains('is-tasmee-ok') && !span.classList.contains('is-tasmee-hint')) {
                span.classList.add('is-tasmee-hidden');
            }
        });

        try {
            item.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (error) {
            // تجاهل
        }
    }

    function completeAyah(number) {
        const item = itemByNumber[number];
        doneSet.add(number);

        if (item) {
            item.classList.add('is-tasmee-done');
            item.classList.remove('is-tasmee-active');
            item.querySelectorAll('.ayah-word').forEach(span => {
                if (!span.classList.contains('is-tasmee-hint')) reveal(span, 'ok');
            });
        }

        updateStatus();
        showSuccess(`ما شاء الله! أتممت آية ${toArabicDigits(number)} — الآيات التي سمّعتها تبقى ظاهرة ومحفوظة.`);
    }

    function armHint() {
        clearTimeout(hintTimer);
        if (!listening) return;

        hintTimer = setTimeout(() => {
            if (listening) giveHint();
        }, 8000);
    }

    function giveHint() {
        if (!listening || pointer >= words.length) return;

        const current = words[pointer];
        reveal(current.span, 'hint');
        pointer++;
        attemptForWord = 0;
        save();
        showAlert('تلميح: الكلمة الذهبية هي التالية — اقرأها وأكمل من بعدها.');
        afterAdvance(current.number);
    }

    function afterAdvance(previousNumber) {
        updateStatus();

        if (pointer >= words.length) {
            finishSurah();
            return;
        }

        const nextWord = words[pointer];

        if (nextWord.number !== previousNumber) {
            completeAyah(previousNumber);
            focusAyah(nextWord.number);
        }

        armHint();
    }

    function finishSurah() {
        save();
        stopListening();
        updateStatus();
        showSuccess('🎉 بارك الله فيك! أتممت تسميع السورة كاملة — كل ما سمّعته محفوظ ويظهر عند رجوعك.');
    }

    const LOOKAHEAD = 6;

    // كلمات كتبها المتعرّف بشكل مختلف أو تخطّاها: نكشفها ونكمل بدل ما يتعلّق التسميع
    function skipWordsTo(index) {
        for (let i = pointer; i < index; i++) {
            words[i]?.span.classList.remove('is-tasmee-hidden', 'is-tasmee-bad');
        }

        pointer = index;
    }

    function consumeWords(heardWords) {
        let processed = 0;

        for (const word of heardWords) {
            processed++;

            if (!listening) break;

            if (pointer >= words.length) {
                finishSurah();
                break;
            }

            const current = words[pointer];

            if (isMatch(word, current.norm)) {
                reveal(current.span, 'ok');
                pointer++;
                attemptForWord = 0;
                save();
                afterAdvance(current.number);
            } else if (pointer > 0 && isMatch(word, words[pointer - 1].norm)) {
                // تكرار للكلمة السابقة — نتجاهله
                continue;
            } else {
                // ربما تخطّى المتعرّف كلمة أو كتبها بعيداً عن الصواب: نبحث عنها في الكلمات القليلة التالية
                let jump = 0;

                for (let k = 1; k <= LOOKAHEAD && pointer + k < words.length; k++) {
                    if (isMatch(word, words[pointer + k].norm)) {
                        jump = k;
                        break;
                    }
                }

                if (jump > 0) {
                    skipWordsTo(pointer + jump);

                    const matched = words[pointer];
                    reveal(matched.span, 'ok');
                    pointer++;
                    attemptForWord = 0;
                    save();
                    afterAdvance(matched.number);
                } else {
                    attemptForWord++;
                    flashWrong(current.span);

                    if (attemptForWord === 1) {
                        showAlert(`لم نطابق «${word}» — أكمل، ونعيدك للكلمة عند التوقف.`);
                    }

                    if (attemptForWord >= 2) {
                        giveHint();
                    }
                }
            }
        }

        return processed;
    }

    function consumeTranscript(text) {
        return consumeWords(normalizeArabic(text).split(' ').filter(Boolean));
    }

    function startListening() {
        if (!SR) {
            showAlert('التسميع الصوتي يحتاج Chrome أو Edge مع اتصال بالإنترنت.');
            return;
        }

        if (listening) return;

        if (pointer >= words.length) {
            showSuccess('أتممت السورة كاملة — التسميع محفوظ بالكامل.');
            return;
        }

        window.rosookhStopAudio?.();
        listening = true;
        attemptForWord = 0;
        restartFailures = 0;

        focusAyah(words[pointer].number);

        micLabel.textContent = 'إيقاف الاستماع';
        micBtn.classList.add('bg-rosookh-blush');

        // على أندرويد لازم المحرك يبدأ داخل ضغطة الزر نفسها بلا انتظار،
        // وإلا يفتح كروم جلسة فاضية ما تلقط ولا كلمة.
        bootRecognition();

    }

    // كروم يقطع الجلسة بعد صمت ويعيد ترقيم النتائج؛ كل محاولة تبدأ بمحرّك جديد
    // وعدّاد صفري حتى لا يتوقف الالتقاط بصمت والواجهة تقول «أنا أسمعك».
    function bootRecognition() {
        if (!listening) return;

        interimConsumed = new Map();
        lastHeardAt = Date.now();
        clearTimeout(restartTimer);
        restartTimer = null;

        if (recognition) {
            try {
                recognition.onend = null;
                recognition.abort();
            } catch (error) {
                // تجاهل
            }
        }

        const engine = new SR();
        recognition = engine;
        // استخدم وسم العربية العام لأن خدمة التعرف في Android لا تدعم
        // ar-SA بنفس الثبات على كل الأجهزة والشبكات.
        engine.lang = 'ar';
        engine.continuous = true;
        engine.interimResults = true;
        engine.maxAlternatives = 1;

        let started = false;
        const startGuard = window.setTimeout(() => {
            if (recognition !== engine || started) return;
            showAlert('ما قدرنا نبدأ التعرّف الصوتي على هذا المتصفح — افتح الموقع في Chrome، أو اسمح بالمايك من علامة القفل بجانب العنوان.');
            stopListening();
        }, 8000);

        engine.onstart = () => {
            if (recognition !== engine) return;

            started = true;
            window.clearTimeout(startGuard);

            // كل جلسة استماع ترقّم نتائجها من جديد — نصفّر العدّ حتى لا تُتجاهل أول الكلمات
            interimConsumed = new Map();
            lastHeardAt = Date.now();
            restartFailures = 0;

            micLabel.textContent = 'إيقاف الميكروفون';
            micBtn.classList.add('bg-rosookh-blush');
            heardEl.textContent = 'أنا أسمعك… اتلُ الآية بصوت واضح';
        };

        engine.onresult = (event) => {
            if (recognition !== engine) return;

            lastHeardAt = Date.now();

            let interim = '';

            for (let i = event.resultIndex; i < event.results.length; i++) {
                const result = event.results[i];
                const transcript = result[0].transcript;
                const heardWords = normalizeArabic(transcript).split(' ').filter(Boolean);
                const already = interimConsumed.get(i) || 0;

                // المطابقة تجري حتى على النتائج المؤقتة لتظهر الكلمة لحظة نطقها
                if (listening && heardWords.length > already) {
                    const processed = consumeWords(heardWords.slice(already));
                    interimConsumed.set(i, already + processed);
                }

                if (result.isFinal) {
                    interimConsumed.delete(i);
                } else {
                    interim += transcript + ' ';
                }
            }

            window.__tasmeeNoSpeech = 0;

            if (interim.trim() && listening) {
                heardEl.textContent = 'سمعت: ' + interim.trim();
            }
        };

        engine.onerror = (event) => {
            if (recognition !== engine) return;
            if (event.error === 'aborted') return;

            if (event.error === 'no-speech') {
                window.__tasmeeNoSpeech = (window.__tasmeeNoSpeech || 0) + 1;

                if (window.__tasmeeNoSpeech === 2) {
                    heardEl.textContent = 'المايك شغّال بس ما وصلنا صوت واضح — قرّب الجهاز وتكلم أعلى وتأكد أن المايك مش مكتوم.';
                }

                return;
            }

            if (event.error === 'not-allowed' || event.error === 'service-not-allowed' || event.error === 'audio-capture') {
                showAlert('لم يُسمح بالوصول إلى الميكروفون. اسمح به من أيقونة القفل في شريط العنوان.');
                stopListening();
            } else if (event.error === 'network') {
                showAlert('خدمة التعرف على الصوت غير متاحة. تأكد من الاتصال بالإنترنت واستخدم Chrome.');
                stopListening();
            } else {
                showAlert(`تعذر التقاط الصوت (${event.error}). جرّب إيقاف المايك من أي تطبيق آخر ثم أعد المحاولة.`);
                stopListening();
            }
        };

        engine.onend = () => {
            if (recognition !== engine) return;

            recognition = null;

            if (!listening) return;

            scheduleRecognitionRestart();
        };

        try {
            engine.start();
            armHint();
        } catch (error) {
            scheduleRecognitionRestart();
        }
    }

    // ===== خدمة رسوخ البديلة (تفريغ على السيرفر) =====
    // حين لا ترجع خدمة التعرّف في المتصفح أي كلمة، يسجّل /js/tasmee-server.js مقاطع
    // قصيرة ويرسلها إلى السيرفر ليُفرَّغها، ونكمل بنفس consumeTranscript.
    var srvActive = false;

    function serverText(text) {
        if (!listening) return;

        consumeTranscript(text);

        if (heardEl) heardEl.textContent = 'التسميع يعمل الآن عبر خدمة رسوخ — تابع التلاوة.';
    }

    function startServerFallback() {
        if (srvActive || !listening) return false;
        if (!window.TasmeeServer || !window.TasmeeServer.supported()) return false;

        srvActive = true;

        if (recognition) {
            try {
                recognition.onend = null;
                recognition.abort();
            } catch (error) {}
            recognition = null;
        }

        clearTimeout(restartTimer);
        restartTimer = null;

        if (heardEl) {
            heardEl.textContent = 'خدمة التعرّف في متصفحك ما رجعت كلمات — أسمعك الآن عبر خدمة رسوخ البديلة…';
        }

        window.TasmeeServer.start({
            url: @json(route('api.tasmee.stt')),
            csrf: (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
            chunkSeconds: 2,
firstChunkSeconds: 1.2,
            onText: serverText,
            onFail: function (status, data) {
                var code = data && data.code ? data.code : '';

                srvActive = false;

                if (code === 'mic_blocked') {
                    showAlert('لم نتمكن من فتح المايك — اسمح به من أيقونة القفل في المتصفح.');
                } else if (status === 503 || code === 'not_configured') {
                    showAlert('خدمة التعرّف في متصفحك ما تعمل، والخدمة البديلة غير مُفعّلة على السيرفر بعد.');
                } else {
                    showAlert('تعذّر تفريغ الصوت من الخدمة البديلة — أعد المحاولة.');
                }

                stopListening();
            },
        }).then(function (started) {
            if (started) return;

            srvActive = false;
            showAlert('لم نتمكن من فتح المايك — اسمح به من أيقونة القفل في المتصفح.');
            stopListening();
        });

        return true;
    }

    function scheduleRecognitionRestart() {
        if (!listening) return;

        restartFailures++;

        if (restartFailures > 8) {
            stopListening();
            showAlert('انقطع الاتصال بالميكروفون — اضغط زر الميكروفون من جديد.');

            return;
        }

        clearTimeout(restartTimer);
        restartTimer = setTimeout(bootRecognition, Math.min(1500, 250 * restartFailures));
    }

    // حماية: أحياناً تبقى جلسة الاستماع مفتوحة بدون أي نتيجة — نعيد تشغيلها بدل أن تعلّق.
    setInterval(() => {
        if (!listening || !recognition) return;

        if (lastHeardAt !== lastSeenHeardAt) {
            lastSeenHeardAt = lastHeardAt;
            silentRestarts = 0;

            return;
        }

        if (Date.now() - lastHeardAt > 5000) {
            // خدمة المتصفح ما رجعت كلمة: نتحوّل إلى خدمة رسوخ البديلة بدل الدوران بلا نتيجة
            if (startServerFallback()) return;

            silentRestarts += 1;

            // ما يظل يعيد المحاولة بصمت للأبد: بعد محاولتين نوضّح السبب
            if (silentRestarts >= 2) {
                stopListening();
                showAlert('المايك شغّال لكن ما وصلنا أي كلام — تأكدي أن الموقع يسمح بالمايك، أو جرّبي زر «سمّع بصوتك» فوق الآيات، أو افتحي الموقع في كروم محدّث.');

                return;
            }

            bootRecognition();
        }
    }, 4000);

    function stopListening() {
        listening = false;
        srvActive = false;

        if (window.TasmeeServer) window.TasmeeServer.stop();

        clearTimeout(hintTimer);
        clearTimeout(restartTimer);
        restartTimer = null;

        // عند التوقف تظهر بقية الآيات كاملة حتى لا يبقى النص مضبباً على القارئ
        words.forEach(word => word.span.classList.remove('is-tasmee-hidden'));

        if (recognition) {
            try {
                recognition.onend = null;
                recognition.stop();
                recognition.abort();
            } catch (error) {
                // تجاهل
            }
            recognition = null;
        }

        micLabel.textContent = 'سمّع بصوتك';
        micBtn.classList.remove('bg-rosookh-blush');

        if (activeNumber !== null) {
            items.forEach(item => item.classList.remove('is-tasmee-active'));
            activeNumber = null;
        }
    }

    function startFrom(number) {
        stopListening();
        pointer = words.findIndex(word => word.number >= number);
        if (pointer < 0) pointer = 0;
        attemptForWord = 0;
        save();
        updateStatus();
        startListening();
    }

    // استرجاع ما تم تسميعه سابقاً: يبقى ظاهراً ومرقّماً
    function restore() {
        const saved = load();
        pointer = saved ? Math.max(0, Math.min(saved.pointer, words.length)) : 0;

        for (let i = 0; i < pointer; i++) {
            const span = words[i].span;
            span.classList.remove('is-tasmee-hidden');
            if (!span.classList.contains('is-tasmee-hint')) {
                span.classList.add('is-tasmee-ok');
            }
        }

        // الآيات التي أُتمّت قبل الإغلاق
        const totals = {};
        const seen = {};
        words.forEach(word => { totals[word.number] = (totals[word.number] || 0) + 1; });
        for (let i = 0; i < pointer; i++) {
            seen[words[i].number] = (seen[words[i].number] || 0) + 1;
        }
        Object.keys(totals).forEach(key => {
            const number = Number(key);
            if ((seen[number] || 0) >= totals[number]) {
                doneSet.add(number);
                itemByNumber[number]?.classList.add('is-tasmee-done');
            }
        });

        updateStatus();

        if (pointer > 0) {
            heardEl.textContent = 'ما سمّعته سابقاً محفوظ وظاهر — اضغط «سمّع بصوتك» لتكمل من حيث وقفت.';
        }
    }

    if (!SR) {
        supportEl.textContent = 'التسميع الصوتي يحتاج متصفح Chrome (أو Edge) مع اتصال بالإنترنت. يمكنك متابعة القراءة والاستماع بشكل عادي.';
        supportEl.classList.remove('hidden');
        micBtn.disabled = true;
        micBtn.classList.add('opacity-50', 'cursor-not-allowed');
    }

    micBtn.addEventListener('click', () => {
        if (window.rosookhLibraryTilawa) {
            if (window.tilawaLibraryIsRunning?.()) window.tilawaLibraryStop?.();
            else window.tilawaLibraryStart?.();
            return;
        }

        if (listening) {
            stopListening();
            heardEl.textContent = pointer > 0 ? 'توقفنا — ما سمّعته يبقى ظاهراً، اضغط المايك لتكمل من نفس الكلمة.' : '';
            return;
        }

        startListening();
    });

    hintBtn.addEventListener('click', () => {
        if (!listening) {
            showAlert('اضغط «سمّع بصوتك» أولاً، ثم يمكنك طلب التلميح في أي لحظة.');
            return;
        }

        giveHint();
    });

    // إعادة التسميع من أول السورة بدون مغادرة الصفحة
    restartBtn?.addEventListener('click', () => {
        stopListening();

        pointer = 0;
        attemptForWord = 0;
        doneSet.clear();
        save();

        words.forEach(word => {
            word.span.classList.remove('is-tasmee-ok', 'is-tasmee-hint', 'is-tasmee-bad');
            word.span.classList.add('is-tasmee-hidden');
        });

        items.forEach(item => item.classList.remove('is-tasmee-done', 'is-tasmee-active'));
        alertEl.classList.add('hidden');
        heardEl.textContent = 'أعدنا السورة من أولها — اضغط «سمّع بصوتك» وابدأ من جديد.';

        updateStatus();

        if (words.length) {
            focusAyah(words[0].number);
        }
    });

    document.querySelectorAll('.ayah-mic-btn').forEach(btn => {
        btn.addEventListener('click', () => startFrom(Number(btn.dataset.ayahNumber)));
    });

    // عند فتح وضع التسميع الكامل (المصحف) نوقف المايك المدمج حتى لا يتداخلا
    document.getElementById('tasmee-open')?.addEventListener('click', () => stopListening());

    // موضع التسميع من الحساب (متصفح آخر) يحلّ محل المحلي إن كان أحدث
    function useServerPointer(payload) {
        const remote = payload?.inline;
        if (!remote || typeof remote.pointer !== 'number') return;

        let local = null;

        try {
            local = JSON.parse(localStorage.getItem(storageKey) || 'null');
        } catch (error) {
            local = null;
        }

        if (!local || (remote.at || 0) > (local.at || 0)) {
            try {
                localStorage.setItem(storageKey, JSON.stringify(remote));
            } catch (error) {
                // تجاهل
            }
        }
    }

    const serverPayload = window.rosookhTasmeeSync?.load();

    if (serverPayload) {
        serverPayload.then(payload => {
            useServerPointer(payload);
            restore();
        });
    } else {
        restore();
    }
});
</script>
@endpush

</x-layouts.adult>
