<x-layouts.admin>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-text">النظام والتحديث</h1>
            <p class="text-rosookh-textMuted">أدوات لاستضافة بلا SSH: تحديث قاعدة البيانات وإدارة الكاش.</p>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-rosookh-leaf/40 bg-rosookh-leaf/10 px-4 py-3 text-sm text-rosookh-leaf">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="card p-5">
                <p class="text-sm text-rosookh-textMuted">إصدار PHP</p>
                <p class="mt-1 font-heading text-lg text-rosookh-text" dir="ltr">{{ $phpVersion }}</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-rosookh-textMuted">إصدار Laravel</p>
                <p class="mt-1 font-heading text-lg text-rosookh-text" dir="ltr">{{ $laravelVersion }}</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-rosookh-textMuted">الكاش</p>
                <p class="mt-1 text-sm text-rosookh-text">
                    الإعدادات: {{ $configCached ? 'مخزّنة ✓' : 'غير مخزّنة' }} —
                    العروض: {{ $viewsCached ? 'مخزّنة ✓' : 'غير مخزّنة' }}
                </p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-rosookh-textMuted">حالة التركيب</p>
                <p class="mt-1 text-sm text-rosookh-text">
                    {{ $installLocked ? 'مكتمل ومقفل ✓' : 'لم يُقفل بعد — احذف INSTALL_TOKEN بعد التركيب' }}
                </p>
            </div>
        </div>

        <div class="card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-heading text-lg text-rosookh-text">قاعدة البيانات</h2>
                    <p class="mt-1 text-sm text-rosookh-textMuted">
                        @if ($pending === [])
                            لا توجد هجرات معلّقة — القاعدة محدّثة.
                        @else
                            {{ count($pending) }} هجرة غير منفّذة.
                        @endif
                    </p>
                </div>

                <form method="post" action="{{ route('admin.system.update') }}">
                    @csrf
                    <input type="hidden" name="action" value="migrate">
                    <button type="submit" class="btn btn-primary btn-sm">تشغيل الهجرات</button>
                </form>
            </div>

            @if ($pending !== [])
                <ul class="mt-3 space-y-1 text-xs text-rosookh-textMuted" dir="ltr">
                    @foreach ($pending as $migration)
                        <li>{{ $migration }}.php</li>
                    @endforeach
                </ul>
            @endif

            @unless ($configWritable)
                <p class="mt-3 text-xs text-red-600">
                    مجلد bootstrap/cache غير قابل للكتابة — اضبط صلاحياته إلى 755 قبل التحديث.
                </p>
            @endunless
        </div>

        <div class="card p-5">
            <h2 class="font-heading text-lg text-rosookh-text">الكاش</h2>
            <p class="mt-1 text-sm text-rosookh-textMuted">
                بعد رفع ملفات جديدة: «بناء الكاش» يُسرّع الموقع. ولو ظهرت تغييرات قديمة، «مسح الكاش» ثم أعد البناء.
            </p>

            <div class="mt-4 flex flex-wrap gap-2">
                <form method="post" action="{{ route('admin.system.update') }}">
                    @csrf
                    <input type="hidden" name="action" value="optimize">
                    <button type="submit" class="btn btn-primary btn-sm">بناء الكاش</button>
                </form>

                <form method="post" action="{{ route('admin.system.update') }}">
                    @csrf
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-ghost btn-sm">مسح الكاش</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
