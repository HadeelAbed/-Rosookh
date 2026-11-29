<x-layouts.child>
    <div class="space-y-5">
        <div class="card p-6 text-center sm:text-right">
            <span class="eyebrow">حكايات السور</span>
            <h1 class="page-title mt-1">قبل ما نحفظ… نعرف الحكاية</h1>
            <p class="lede text-sm mt-1">كل سورة عندها حكاية ودروس، اضغط على أي سورة واسمع أو اقرأ قصتها.</p>
        </div>

        @if ($surahs->isEmpty())
            <div class="card p-8 text-center">
                <p class="text-3xl">🌱</p>
                <p class="mt-3 text-sm text-rosookh-textMuted">الحكايات بتوصل قريباً… ارجع بعد شوي.</p>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($surahs as $surah)
                    <div>
                        <div class="mb-2 flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rosookh-primary/10 text-sm font-bold text-rosookh-primary">{{ $surah->number }}</span>
                            <span class="font-heading text-sm text-rosookh-text">{{ $surah->name_ar }}</span>
                        </div>
                        <x-quran.surah-story :story="$surah->story" />
                    </div>
                @endforeach
            </div>

            <p class="text-center text-xs text-rosookh-textMuted">باقي السور نجهّز لها حكايات… تابعنا 🌿</p>
        @endif
    </div>
</x-layouts.child>
