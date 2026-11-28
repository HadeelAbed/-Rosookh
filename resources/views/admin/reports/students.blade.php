<x-layouts.admin>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-text">تقدّم الطلاب</h1>
                <p class="text-rosookh-textMuted">لكل طالب: خططه، نسبة إنجاز مهامه، جلساته، ومراجعاته المتأخرة.</p>
            </div>

            <a href="{{ route('admin.reports.index') }}" class="text-sm text-rosookh-primary hover:underline">رجوع للتقارير</a>
        </div>

        <form method="GET" action="{{ route('admin.reports.students') }}" class="card p-4 flex flex-col sm:flex-row gap-3">
            <input type="text" name="q" value="{{ $search }}" class="input" placeholder="ابحث بالاسم أو البريد">
            <button type="submit" class="btn-secondary whitespace-nowrap">بحث</button>
            @if ($search !== '')
                <a href="{{ route('admin.reports.students') }}" class="btn-outline whitespace-nowrap">إلغاء</a>
            @endif
        </form>

        <div class="card p-6 overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="text-rosookh-textMuted">
                    <tr class="border-b border-rosookh-border">
                        <th class="py-2 font-medium">الطالب</th>
                        <th class="py-2 font-medium">النوع</th>
                        <th class="py-2 font-medium">الخطط (نشطة/كلها)</th>
                        <th class="py-2 font-medium">إنجاز المهام</th>
                        <th class="py-2 font-medium">جلسات مكتملة</th>
                        <th class="py-2 font-medium">آخر جلسة</th>
                        <th class="py-2 font-medium">مراجعات (متأخرة/مستحقة)</th>
                        <th class="py-2 font-medium">آخر دخول</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        @php
                            $plans = $planStats[$student->id] ?? null;
                            $items = $itemStats[$student->id] ?? null;
                            $sessions = $sessionStats[$student->id] ?? null;
                            $reviews = $reviewStats[$student->id] ?? null;
                            $totalItems = (int) ($items->total ?? 0);
                            $doneItems = (int) ($items->done ?? 0);
                            $percent = $totalItems > 0 ? round($doneItems / $totalItems * 100) : 0;
                            $lastSessionAt = $sessions->last_at ?? null;
                        @endphp
                        <tr class="border-b border-rosookh-border/50">
                            <td class="py-2">
                                <span class="block text-rosookh-text">{{ $student->name }}</span>
                                <span class="block text-xs text-rosookh-textMuted" dir="ltr">{{ $student->email }}</span>
                            </td>
                            <td class="py-2 text-rosookh-textMuted">{{ $typeLabels[$student->type] ?? $student->type }}</td>
                            <td class="py-2 text-rosookh-text">{{ (int) ($plans->active ?? 0) }} / {{ (int) ($plans->total ?? 0) }}</td>
                            <td class="py-2">
                                <div class="flex items-center gap-2">
                                    <div class="w-16 h-2 rounded-full bg-rosookh-bg overflow-hidden">
                                        <div class="h-full bg-rosookh-primary" style="width: {{ $percent }}%"></div>
                                    </div>
                                    <span class="text-xs text-rosookh-textMuted">{{ $percent }}%</span>
                                </div>
                            </td>
                            <td class="py-2 text-rosookh-text">{{ (int) ($sessions->completed ?? 0) }}</td>
                            <td class="py-2 text-rosookh-textMuted">{{ $lastSessionAt ? \Illuminate\Support\Carbon::parse($lastSessionAt)->diffForHumans() : '—' }}</td>
                            <td class="py-2">
                                @php $overdue = (int) ($reviews->overdue ?? 0); @endphp
                                <span class="{{ $overdue > 0 ? 'text-rosookh-blush font-medium' : 'text-rosookh-textMuted' }}">
                                    {{ $overdue }} / {{ (int) ($reviews->due ?? 0) }}
                                </span>
                            </td>
                            <td class="py-2 text-rosookh-textMuted">{{ $student->last_login_at?->diffForHumans() ?? 'لم يدخل بعد' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-rosookh-textMuted">لا يوجد طلاب مطابقون.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="pt-4">
                {{ $students->links() }}
            </div>
        </div>
    </div>
</x-layouts.admin>
