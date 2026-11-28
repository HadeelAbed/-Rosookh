<x-layouts.adult>
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-primary">الآيات المحفوظة</h1>
                <p class="text-rosookh-textMuted">علاماتك داخل المصحف — اضغط زر الحفظ عند أي آية لتصل هنا.</p>
            </div>
            <a href="{{ route('adult.library.index') }}" class="btn-outline">العودة للمكتبة</a>
        </div>

        @if (session('success'))
            <div class="rounded-button border border-rosookh-leaf/40 bg-rosookh-leaf/10 px-4 py-3 text-sm text-rosookh-text">
                {{ session('success') }}
            </div>
        @endif

        @if ($saved->isEmpty())
            <div class="card p-12 text-center">
                <svg class="w-16 h-16 mx-auto text-rosookh-textMuted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path></svg>
                <h3 class="mt-4 text-lg font-medium text-rosookh-text">لا توجد آيات محفوظة بعد</h3>
                <p class="text-rosookh-textMuted mt-1">افتح أي سورة واضغط أيقونة الحفظ بجانب الآية.</p>
                <a href="{{ route('adult.library.index') }}" class="mt-4 inline-block btn-primary">تصفح السور</a>
            </div>
        @else
            <p class="text-sm text-rosookh-textMuted">{{ $saved->count() }} آية محفوظة في {{ $saved->groupBy(fn ($row) => $row->ayah?->surah_id)->count() }} سورة</p>

            <div class="space-y-4">
                @foreach ($saved->groupBy(fn ($row) => $row->ayah?->surah?->number) as $rows)
                    @php($firstAyah = $rows->first()->ayah)
                    <div class="card p-4">
                        <div class="flex items-center justify-between mb-2">
                            <h2 class="font-heading text-lg text-rosookh-text">{{ $firstAyah?->surah?->name_ar ?? 'سورة' }}</h2>
                            <span class="text-sm text-rosookh-textMuted">{{ $rows->count() }} آية</span>
                        </div>

                        <ul class="divide-y divide-rosookh-border/60">
                            @foreach ($rows as $row)
                                @php($ayah = $row->ayah)
                                @continue(! $ayah)
                                <li class="py-3 flex items-start gap-3">
                                    <span class="mt-1 text-xs font-mono text-rosookh-textMuted">{{ $ayah->number_in_surah }}</span>

                                    <a href="{{ route('adult.library.surah', $ayah->surah) }}#ayah-{{ $ayah->number_in_surah }}"
                                       class="quran-text flex-1 text-right leading-loose hover:text-rosookh-primary transition-colors">
                                        {{ $ayah->text_uthmani }}
                                    </a>

                                    <form method="POST" action="{{ route('adult.library.saved.toggle') }}" class="flex-shrink-0">
                                        @csrf
                                        <input type="hidden" name="ayah_id" value="{{ $ayah->id }}">
                                        <button type="submit"
                                                class="p-2 rounded-full bg-rosookh-secondary/50 hover:bg-rosookh-primary/15 hover:text-rosookh-primary transition-colors text-rosookh-text"
                                                title="إزالة من المحفوظات"
                                                aria-label="إزالة الآية من المحفوظات">
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M6.75 3A1.75 1.75 0 005 4.75v16.5l7-3.5 7 3.5V4.75A1.75 1.75 0 0017.25 3H6.75z"></path></svg>
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.adult>
