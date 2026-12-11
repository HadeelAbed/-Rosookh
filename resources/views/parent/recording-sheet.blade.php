<x-dynamic-component :component="$layout ?? 'layouts.parent'" title="ورقة التسجيل">
    <div class="mx-auto max-w-4xl space-y-5" data-recording-sheet>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="eyebrow">أصوات الحكايات</span>
                <h1 class="page-title mt-2">ورقة التسجيل</h1>
                @if ($canUpload)
                    <p class="lede mt-2 text-sm">كل مشهد = ملف واحد. سجّليه وسمّيه كما هو مكتوب، وبعدها يشتغل تلقائياً في صفحة الحكاية.</p>
                @else
                    <p class="lede mt-2 text-sm">هنا نصوص المشاهد وأسماؤها. أصوات الحكايات تُدار من الإدارة، فلا يمكن تغييرها من حساب ولي الأمر.</p>
                @endif
            </div>
            <a href="{{ $canUpload ? route('admin.dashboard') : route('parent.dashboard') }}" class="btn btn-secondary">
                {{ $canUpload ? 'لوحة التحكم' : 'لوحة الأبناء' }}
            </a>
        </div>

        <div class="card p-5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="chip bg-rosookh-bgDeep text-rosookh-primary">{{ $totalScenes }} مشهد</span>
                <span class="chip bg-rosookh-leaf/15 text-rosookh-leaf">تسجيل بشري: {{ $totalRecorded }}</span>
                @if ($totalScenes - $totalRecorded > 0)
                    <span class="chip bg-white text-rosookh-textMuted border border-rosookh-border">باقي: {{ $totalScenes - $totalRecorded }}</span>
                @endif
            </div>

            <p class="mt-3 text-xs leading-6 text-rosookh-textMuted">المشاهد حالياً عندها صوت آلي مؤقت. أي تسجيل بشري بنفس الاسم (wav أو m4a) بياخد الأولوية تلقائياً ويتشغّل مكانه.</p>

            <ul class="mt-4 space-y-1.5 text-sm leading-7 text-rosookh-textMuted">
                <li>اسم الملف يجب أن يكون بالضبط: <span class="font-mono text-rosookh-text">1-1.mp3</span> (رقم السورة ثم رقم المشهد).</li>
                <li>المسجّل يقبل <span class="font-mono">mp3</span> أو <span class="font-mono">wav</span> أو <span class="font-mono">m4a</span>.</li>
                <li>المكان: مجلد <span class="font-mono text-rosookh-text">public/audio/stories</span> داخل المشروع.</li>
                <li>اقرئي بهدوء وبسرعة أبطأ قليلاً، ووقفة قصيرة بين الجمل.</li>
            </ul>

            <label class="mt-4 flex items-center gap-2 text-sm text-rosookh-text">
                <input type="checkbox" data-only-pending class="h-4 w-4 rounded border-rosookh-border text-rosookh-primary">
                اعرضي المشاهد اللي بلا تسجيل بشري فقط
            </label>
        </div>

        <div class="space-y-4">
            @foreach ($items as $item)
                <section class="card overflow-hidden" data-surah-block>
                    <div class="flex flex-wrap items-center gap-3 border-b border-rosookh-border/70 px-5 py-4">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-rosookh-primary text-sm font-bold text-white">{{ $item['surah']->number }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-heading text-base text-rosookh-text">سورة {{ $item['surah']->name_ar }}</p>
                            <p class="text-xs text-rosookh-textMuted">{{ $item['tagline'] }}</p>
                        </div>
                        <span class="chip {{ $item['recorded'] === $item['total'] ? 'bg-rosookh-leaf/15 text-rosookh-leaf' : 'bg-rosookh-bgDeep text-rosookh-primary' }}">
                            {{ $item['recorded'] }} / {{ $item['total'] }}
                        </span>
                    </div>

                    <ol class="divide-y divide-rosookh-border/60">
                        @foreach ($item['scenes'] as $scene)
                            <li class="px-5 py-4 {{ $scene['recorded'] ? 'bg-rosookh-leaf/5' : '' }}" data-scene-row data-recorded="{{ $scene['recorded'] ? '1' : '0' }}">
                                <div class="flex items-start gap-3">
                                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-rosookh-bgDeep text-[0.7rem] font-bold text-rosookh-primary">{{ $loop->iteration }}</span>

                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm leading-7 text-rosookh-text">{{ $scene['text'] }}</p>

                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                            <code class="rounded-md bg-white px-2 py-1 text-[0.7rem] text-rosookh-textMuted border border-rosookh-border">{{ $scene['filename'] }}</code>

                                            <button type="button" class="btn btn-secondary !py-1 !px-3 !text-xs" data-copy="{{ $scene['text'] }}">نسخ النص</button>
                                            <button type="button" class="btn btn-secondary !py-1 !px-3 !text-xs" data-copy="{{ $scene['filename'] }}.mp3">نسخ الاسم</button>

                                            @if ($scene['recorded'])
                                                <span class="text-[0.7rem] font-bold text-rosookh-leaf">✓ تسجيل بشري</span>
                                            @elseif ($scene['automated'])
                                                <span class="text-[0.7rem] font-bold text-rosookh-textMuted">صوت آلي</span>
                                            @else
                                                <span class="text-[0.7rem] font-bold text-rosookh-blush">بلا صوت</span>
                                            @endif

                                            @if ($scene['audio'])
                                                <a href="{{ $scene['audio'] }}" target="_blank" rel="noopener" class="text-[0.7rem] font-bold text-rosookh-primary underline">استمع</a>
                                            @endif
                                        </div>

                                        @if ($canUpload)
                                        <form method="POST" action="{{ route('admin.recording-sheet.upload', ['surah' => $item['surah']->number, 'scene' => $loop->iteration]) }}"
                                              enctype="multipart/form-data" class="mt-3" data-upload-form>
                                            @csrf
                                            <label class="inline-flex items-center gap-2 rounded-xl border-2 border-dashed border-rosookh-primary/30 bg-rosookh-bgDeep/40 px-3 py-2 text-xs font-semibold text-rosookh-primary cursor-pointer hover:bg-rosookh-bgDeep transition">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L8 8m4-4l4 4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                                                <span data-file-label>{{ $scene['recorded'] ? 'استبدلي التسجيل' : 'ارفعي تسجيل المشهد' }}</span>
                                                <input type="file" name="audio" accept="audio/*" class="sr-only" required data-file-input>
                                            </label>
                                            <p class="mt-1 text-[0.65rem] text-rosookh-textMuted" data-file-hint>اختيار الملف يبدأ الرفع مباشرة — mp3 أو wav أو m4a، حتى 20 ميجا.</p>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endforeach
        </div>
    </div>

    @push('scripts')
        <script>
            document.querySelectorAll('[data-copy]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const value = button.dataset.copy;
                    try {
                        await navigator.clipboard.writeText(value);
                        const original = button.textContent;
                        button.textContent = 'تم النسخ';
                        setTimeout(() => (button.textContent = original), 1400);
                    } catch (error) {
                        button.textContent = 'تعذّر النسخ';
                    }
                });
            });

            document.querySelectorAll('[data-file-input]').forEach((input) => {
                input.addEventListener('change', () => {
                    const form = input.closest('[data-upload-form]');
                    const hint = form.querySelector('[data-file-hint]');
                    const label = form.querySelector('[data-file-label]');

                    if (!input.files || !input.files.length) return;

                    if (hint) hint.textContent = 'جارٍ رفع «' + input.files[0].name + '»…';
                    if (label) label.textContent = 'جارٍ الرفع…';
                    form.submit();
                });
            });

            const onlyPending = document.querySelector('[data-only-pending]');
            if (onlyPending) {
                onlyPending.addEventListener('change', () => {
                    document.querySelectorAll('[data-surah-block]').forEach((block) => {
                        let visible = 0;
                        block.querySelectorAll('[data-scene-row]').forEach((row) => {
                            const hide = onlyPending.checked && row.dataset.recorded === '1';
                            row.classList.toggle('hidden', hide);
                            if (!hide) visible += 1;
                        });
                        block.classList.toggle('hidden', visible === 0);
                    });
                });
            }
        </script>
    @endpush
</x-dynamic-component>
