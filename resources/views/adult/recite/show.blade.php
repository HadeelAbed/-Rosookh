<x-layouts.adult>
    <style>
        .recite-word { display: inline-block; padding: 0 .18rem; border-radius: .4rem; transition: filter .25s ease, opacity .25s ease, color .25s ease, background-color .25s ease; }
        .recite-word.is-hidden { filter: blur(7px); opacity: .3; user-select: none; }
        .recite-word.is-ok { color: var(--color-rosookh-leaf, #a8c686); }
        .recite-word.is-bad { color: #fff; background-color: rgba(217, 106, 106, .35); animation: recite-word-shake .35s ease; }
        @keyframes recite-word-shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-3px); }
            75% { transform: translateX(3px); }
        }
    </style>

    <div class="space-y-6">
        <!-- Header -->
        <div class="card p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
                <div>
                    <h1 class="font-heading text-2xl text-rosookh-text">التسميع الذاتي</h1>
                    <p class="text-rosookh-textMuted">اضغط المايك وسمّع بصوتك — الكلمات التي تقولها تظهر فوراً، وما سمّعته يبقى محفوظاً حتى عند رجوعك</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-3 py-1 bg-rosookh-secondary/50 text-rosookh-text rounded-full text-sm font-medium">
                        {{ $ayahs->count() }} آية
                    </span>
                    <select id="reciter-select" class="input w-auto">
                        @foreach ($recitations as $recitation)
                            <option value="{{ $recitation->slug }}" {{ $recitation->is_default ? 'selected' : '' }}>
                                {{ $recitation->name_ar }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Progress -->
            <div class="mb-4">
                <div class="flex justify-between text-sm text-rosookh-textMuted mb-1">
                    <span>التقدم</span>
                    <span id="progress-text">1 من {{ $ayahs->count() }}</span>
                </div>
                <div class="w-full h-2 bg-rosookh-border rounded-full overflow-hidden">
                    <div id="progress-bar" class="h-full bg-rosookh-primary rounded-full transition-all duration-300" style="width: {{ 100 / max(1, $ayahs->count()) }}%"></div>
                </div>
            </div>

        <!-- Ayah Cards -->
        <div class="card overflow-hidden">
            <div class="divide-y divide-rosookh-border/50" id="recite-container">
                @foreach ($ayahs as $index => $ayah)
                    <article class="recite-ayah p-6 {{ $index === 0 ? '' : 'hidden' }}"
                             data-index="{{ $index }}"
                             data-ayah-id="{{ $ayah->id }}"
                             data-ayah-number="{{ $ayah->number_in_surah }}">
                        <!-- Ayah Header -->
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-lg bg-rosookh-primary/10 flex items-center justify-center text-rosookh-primary font-bold">
                                    {{ $ayah->number_in_surah }}
                                </span>
                                <div>
                                    <p class="font-medium text-rosookh-text">{{ $surah->name_ar }}</p>
                                    <p class="text-sm text-rosookh-textMuted">صفحة {{ $ayah->page_number }} • جزء {{ $ayah->juz_number }}</p>
                                </div>
                            </div>
                            @if ($ayah->sajdah)
                                <span class="px-3 py-1 bg-rosookh-leaf/10 text-rosookh-leaf rounded-full text-sm font-medium">سجدة</span>
                            @endif
                        </div>

                        <!-- Hidden Text Area -->
                        <div class="mb-6">
                            <label class="block text-sm text-rosookh-textMuted mb-2">النص المخفي (اضغط للكشف)</label>
                            <div id="hidden-text-{{ $index }}" class="quran-text-large text-center p-8 bg-rosookh-secondary/30 rounded-xl cursor-pointer transition-all duration-200 hover:bg-rosookh-secondary/50 relative overflow-hidden"
                                 data-ayah-text="{{ $ayah->text_uthmani }}"
                                 data-revealed="false">
                                <div class="hidden-text-overlay absolute inset-0 bg-rosookh-secondary/30 flex items-center justify-center">
                                    <div class="flex flex-col items-center gap-3 text-rosookh-textMuted">
                                        <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        <span class="text-lg font-medium">اضغط لإظهار الآية</span>
                                        <span class="text-sm">(أو اضغط مساحة)</span>
                                    </div>
                                </div>
                                <div class="actual-text hidden" dir="rtl">
                                    @foreach (preg_split('/\s+/u', trim($ayah->text_uthmani)) as $word)
                                        <span class="recite-word is-hidden">{{ $word }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Audio Player -->
                        <div class="flex items-center justify-center gap-4 mb-6">
                            <button class="recite-play-btn p-3 rounded-full bg-rosookh-primary text-white hover:bg-rosookh-primary/90 transition-colors shadow-lg"
                                    data-ayah-id="{{ $ayah->id }}"
                                    aria-label="استمع للآية">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </button>
                            <button class="recite-mic-btn p-3 rounded-full bg-rosookh-blush/15 text-rosookh-blush hover:bg-rosookh-blush/20 transition-colors"
                                    data-ayah-index="{{ $index }}"
                                    title="سمّع بصوتك — يظهر ما تقوله"
                                    aria-label="تسميع الآية بالميكروفون">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a5.5 5.5 0 005.5-5.5V6a5.5 5.5 0 00-11 0v7a5.5 5.5 0 005.5 5.5z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M5 12v.5a7 7 0 0014 0V12M12 19.5V22"></path></svg>
                                <span class="sr-only">سمّع بصوتك</span>
                            </button>
                        </div>

                        <p class="recite-heard text-center text-sm text-rosookh-textMuted min-h-[1.5rem] mb-4" data-index="{{ $index }}"></p>

                        <!-- Self-Assessment -->
                        <div class="pt-4 border-t border-rosookh-border/50">
                            <p class="text-sm text-rosookh-textMuted mb-3">كيف كان أداؤك؟</p>
                            <div class="flex gap-3">
                                <button class="recite-rating-btn flex-1 py-3 rounded-xl border-2 border-rosookh-leaf/30 text-rosookh-leaf hover:bg-rosookh-leaf/10 transition-all font-medium"
                                        data-rating="perfect"
                                        data-ayah-index="{{ $index }}">
                                    <div class="flex flex-col items-center gap-1">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        <span>ممتاز</span>
                                        <span class="text-xs">بدون أخطاء</span>
                                    </div>
                                </button>
                                <button class="recite-rating-btn flex-1 py-3 rounded-xl border-2 border-rosookh-primary/35 text-rosookh-primary hover:bg-rosookh-primary/10 transition-all font-medium"
                                        data-rating="good"
                                        data-ayah-index="{{ $index }}">
                                    <div class="flex flex-col items-center gap-1">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                                        <span>جيد</span>
                                        <span class="text-xs">خطأ بسيط</span>
                                    </div>
                                </button>
                                <button class="recite-rating-btn flex-1 py-3 rounded-xl border-2 border-rosookh-blush/40 text-rosookh-blush hover:bg-rosookh-blush/10 transition-all font-medium"
                                        data-rating="needs_work"
                                        data-ayah-index="{{ $index }}">
                                    <div class="flex flex-col items-center gap-1">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        <span>يحتاج عمل</span>
                                        <span class="text-xs">عدة أخطاء</span>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Navigation -->
                        <div class="flex justify-between mt-6 pt-4 border-t border-rosookh-border/50">
                            <button class="recite-prev-btn btn-secondary {{ $index === 0 ? 'hidden' : '' }}"
                                    data-index="{{ $index - 1 }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                السابقة
                            </button>
                            <div class="text-sm text-rosookh-textMuted">
                                آية {{ $index + 1 }} من {{ $ayahs->count() }}
                            </div>
                            @if ($index === $ayahs->count() - 1)
                                <button class="recite-finish-btn btn-primary">
                                    إنهاء التسميع
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                </button>
                            @else
                                <button class="recite-next-btn btn-primary" data-index="{{ $index + 1 }}">
                                    التالية
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <!-- Completion Summary -->
        <div id="recite-complete" class="hidden card p-8 text-center">
            <svg class="w-20 h-20 mx-auto text-rosookh-primary mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <h2 class="font-heading text-2xl text-rosookh-text mb-2">أتممت خطة اليوم!</h2>
            <p id="completion-message" class="text-rosookh-text mb-3"></p>
            <p id="completion-review" class="text-sm text-rosookh-blush mb-3 hidden"></p>
            <p class="text-rosookh-textMuted mb-6">
                ممتاز: <span id="perfect-count" class="font-bold text-rosookh-leaf">0</span> |
                جيد: <span id="good-count" class="font-bold text-rosookh-primary">0</span> |
                يحتاج عمل: <span id="needs-work-count" class="font-bold text-rosookh-blush">0</span>
            </p>
            <div class="flex flex-wrap justify-center gap-3">
                <button id="save-session" class="btn-primary">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                    حفظ الجلسة
                </button>
                <button id="back-to-ayahs" type="button" class="btn-outline">العودة للآيات وتعديل التقييم</button>
                <a href="{{ route('adult.dashboard') }}" class="btn-outline">العودة للرئيسية</a>
            </div>
        </div>
    </div>

@push('scripts')
<script src="{{ asset('js/tasmee-server.js') }}"></script>
@php
    $reciteConfig = [
        'surahId' => $surah->id,
        'ayahStart' => $ayahs->first()->number_in_surah ?? 1,
        'ayahEnd' => $ayahs->last()->number_in_surah ?? 1,
        'storageKey' => 'rosookh.recite.'.($planItem?->id ?? 's'.$surah->id),
        'progressUrl' => route('api.tasmee.progress.show', $surah),
        'progressStoreUrl' => route('api.tasmee.progress.store', $surah),
        'sttUrl' => route('api.tasmee.stt'),
        'dashboardUrl' => route('adult.dashboard'),
    ];
@endphp
<script id="recite-config" type="application/json">@json($reciteConfig)</script>
<script src="{{ asset('js/recite.js') }}?v={{ @filemtime(public_path('js/recite.js')) }}"></script>
@endpush

</x-layouts.adult>
