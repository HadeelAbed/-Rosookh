<x-layouts.admin>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-text">التقارير</h1>
            <p class="text-rosookh-textMuted">ملخص أرقام المنصة</p>
        </div>

        @php
            $counts = [
                'إجمالي المستخدمين' => \App\Models\User::count(),
                'المستخدمون النشطون' => \App\Models\User::where('is_active', true)->count(),
                'الجلسات المكتملة' => \App\Models\Session::completed()->count(),
                'الخطط النشطة' => \App\Models\MemorizationPlan::where('status', 'active')->count(),
                'السور' => \App\Models\Surah::count(),
                'التلاوات' => \App\Models\Recitation::count(),
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($counts as $label => $value)
                <div class="card p-6">
                    <p class="text-sm text-rosookh-textMuted">{{ $label }}</p>
                    <p class="text-3xl font-bold text-rosookh-text mt-1">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">المستخدمون حسب النوع</h2>
            <div class="space-y-3">
                @foreach (\App\Models\User::selectRaw('type, count(*) as count')->groupBy('type')->pluck('count', 'type') as $type => $count)
                    <div class="flex items-center justify-between">
                        <span class="text-rosookh-text">{{ ['adult' => 'كبار', 'child' => 'أطفال', 'parent' => 'أولياء أمور', 'admin' => 'مديرون'][$type] ?? $type }}</span>
                        <span class="font-medium text-rosookh-text">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.admin>
