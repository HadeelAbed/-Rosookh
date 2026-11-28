<x-layouts.admin>
    @php
        $maxRegistrations = max(1, $registrations->max('count'));
        $maxActivity = max(1, $activity->max('count'));
        $activityTotal = $activity->sum('count');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-text">التقارير</h1>
                <p class="text-rosookh-textMuted">أرقام المنصة الحقيقية: من سجّل، من نشط، ومن توقف.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @foreach ($periods as $value => $label)
                    <a href="{{ route('admin.reports.index', ['period' => $value]) }}"
                       class="px-3 py-1.5 rounded-full text-sm border {{ $period === $value ? 'bg-rosookh-primary text-rosookh-bg border-rosookh-primary' : 'border-rosookh-border text-rosookh-textMuted hover:text-rosookh-text' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.reports.students') }}" class="btn-secondary text-sm">تقدّم الطلاب</a>
            <a href="{{ route('admin.reports.export', ['period' => $period]) }}" class="btn-outline text-sm">تصدير CSV</a>
        </div>

        {{-- مؤشرات المستخدمين --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ([
                ['إجمالي المستخدمين', $stats['total_users'], $stats['active_users'].' حساب نشط'],
                ['جدد في الفترة', $stats['new_users'], 'من تسجيلات هذه الفترة'],
                ['دخلوا في الفترة', $stats['logged_in'], 'نشاط دخول فعلي'],
                ['لم يدخلوا منذ 30 يوماً', $stats['dormant'], 'مرشّحون للمتابعة'],
            ] as [$label, $value, $note])
                <div class="card p-6">
                    <p class="text-sm text-rosookh-textMuted">{{ $label }}</p>
                    <p class="text-3xl font-bold text-rosookh-text mt-1">{{ $value }}</p>
                    <p class="text-xs text-rosookh-textMuted mt-1">{{ $note }}</p>
                </div>
            @endforeach
        </div>

        {{-- نشاط الحفظ اليومي --}}
        <div class="card p-6 space-y-4">
            <div class="flex items-center justify-between gap-4">
                <h2 class="font-heading text-lg text-rosookh-text">نشاط الحفظ في الفترة</h2>
                <span class="text-sm text-rosookh-textMuted">{{ $activityTotal }} جلسة مكتملة</span>
            </div>

            <div class="flex items-end gap-1 h-32" dir="ltr">
                @foreach ($activity as $bucket)
                    <div class="flex-1 min-w-0 group relative flex flex-col justify-end h-full">
                        <div class="w-full rounded-t bg-rosookh-primary/80"
                             style="height: {{ max(2, round($bucket['count'] / $maxActivity * 100)) }}%"
                             title="{{ $bucket['label'] }}: {{ $bucket['count'] }}"></div>
                    </div>
                @endforeach
            </div>

            <div class="flex justify-between text-xs text-rosookh-textMuted" dir="ltr">
                <span>{{ $activity->first()['label'] ?? '' }}</span>
                <span>{{ $activity->last()['label'] ?? '' }}</span>
            </div>

            @if ($activityTotal === 0)
                <p class="text-sm text-rosookh-blush">لا توجد جلسات مكتملة في هذه الفترة.</p>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- التوزيع حسب النوع --}}
            <div class="card p-6 space-y-4">
                <h2 class="font-heading text-lg text-rosookh-text">المستخدمون حسب النوع</h2>

                @forelse ($byType as $type => $count)
                    @php $percent = $stats['total_users'] > 0 ? round($count / $stats['total_users'] * 100) : 0; @endphp
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-rosookh-text">{{ $typeLabels[$type] ?? $type }}</span>
                            <span class="text-rosookh-textMuted">{{ $count }} ({{ $percent }}%)</span>
                        </div>
                        <div class="h-2 rounded-full bg-rosookh-bg overflow-hidden">
                            <div class="h-full bg-rosookh-primary" style="width: {{ $percent }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-rosookh-textMuted">لا يوجد مستخدمون بعد.</p>
                @endforelse

                <div class="pt-4 border-t border-rosookh-border grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <p class="text-rosookh-textMuted">بريد موثّق</p>
                        <p class="font-bold text-rosookh-text">{{ $stats['verified_users'] }}</p>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted">لم يدخلوا أبداً</p>
                        <p class="font-bold text-rosookh-text">{{ $stats['never_logged_in'] }}</p>
                    </div>
                </div>
            </div>

            {{-- التسجيلات --}}
            <div class="card p-6 space-y-4">
                <h2 class="font-heading text-lg text-rosookh-text">التسجيلات (آخر 6 أشهر)</h2>

                <div class="space-y-3">
                    @foreach ($registrations as $month)
                        <div class="flex items-center gap-3">
                            <span class="text-xs text-rosookh-textMuted w-16 shrink-0" dir="ltr">{{ $month['label'] }}</span>
                            <div class="flex-1 h-6 rounded-lg bg-rosookh-bg overflow-hidden">
                                <div class="h-full bg-rosookh-sage/70"
                                     style="width: {{ round($month['count'] / $maxRegistrations * 100) }}%"></div>
                            </div>
                            <span class="text-sm font-medium text-rosookh-text w-8 text-left">{{ $month['count'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- نشاط الحفظ والمراجعة --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="card p-6 space-y-4">
                <h2 class="font-heading text-lg text-rosookh-text">الحفظ والخطط</h2>

                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-rosookh-textMuted">جلسات مكتملة في الفترة</p>
                        <p class="text-2xl font-bold text-rosookh-text">{{ $sessions['in_period'] }}</p>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted">آيات محفوظة في الفترة</p>
                        <p class="text-2xl font-bold text-rosookh-text">{{ $sessions['ayahs_in_period'] }}</p>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted">جلسات مكتملة (كل الوقت)</p>
                        <p class="text-2xl font-bold text-rosookh-text">{{ $sessions['completed'] }}</p>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted">خطط نشطة</p>
                        <p class="text-2xl font-bold text-rosookh-text">{{ $plans['active'] }}</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-rosookh-border grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <p class="text-rosookh-textMuted">خطط مكتملة</p>
                        <p class="font-bold text-rosookh-text">{{ $plans['completed'] }}</p>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted">بلا خطة حفظ</p>
                        <p class="font-bold text-rosookh-text">{{ $plans['without_plan'] }}</p>
                    </div>
                </div>
            </div>

            <div class="card p-6 space-y-4">
                <h2 class="font-heading text-lg text-rosookh-text">المراجعة المتباعدة</h2>

                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-rosookh-textMuted">إجمالي الآيات في الطابور</p>
                        <p class="text-2xl font-bold text-rosookh-text">{{ $reviews['total'] }}</p>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted">مستحقة الآن</p>
                        <p class="text-2xl font-bold text-rosookh-text">{{ $reviews['due'] }}</p>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted">متأخرة</p>
                        <p class="text-2xl font-bold {{ $reviews['overdue'] > 0 ? 'text-rosookh-blush' : 'text-rosookh-text' }}">{{ $reviews['overdue'] }}</p>
                    </div>
                    <div>
                        <p class="text-rosookh-textMuted">أُنجزت في الفترة</p>
                        <p class="text-2xl font-bold text-rosookh-text">{{ $reviews['done_in_period'] }}</p>
                    </div>
                </div>

                @if ($reviews['overdue'] > 0)
                    <p class="text-xs text-rosookh-blush">
                        يوجد {{ $reviews['overdue'] }} مراجعة متأخرة — الطلاب يحتاجون تنبيهاً.
                    </p>
                @endif
            </div>
        </div>

        {{-- أحدث المستخدمين --}}
        <div class="card p-6 space-y-4 overflow-x-auto">
            <div class="flex items-center justify-between gap-4">
                <h2 class="font-heading text-lg text-rosookh-text">أحدث المستخدمين</h2>
                <a href="{{ route('admin.users.index') }}" class="text-sm text-rosookh-primary hover:underline">كل المستخدمين</a>
            </div>

            <table class="w-full text-sm text-right">
                <thead class="text-rosookh-textMuted">
                    <tr class="border-b border-rosookh-border">
                        <th class="py-2 font-medium">الاسم</th>
                        <th class="py-2 font-medium">النوع</th>
                        <th class="py-2 font-medium">الحالة</th>
                        <th class="py-2 font-medium">آخر دخول</th>
                        <th class="py-2 font-medium">الانضمام</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latestUsers as $user)
                        <tr class="border-b border-rosookh-border/50">
                            <td class="py-2 text-rosookh-text">{{ $user->name }}</td>
                            <td class="py-2 text-rosookh-textMuted">{{ $typeLabels[$user->type] ?? $user->type }}</td>
                            <td class="py-2">
                                <span class="px-2 py-0.5 rounded-full text-xs {{ $user->is_active ? 'badge badge-success' : 'badge badge-danger' }}">
                                    {{ $user->is_active ? 'نشط' : 'معطّل' }}
                                </span>
                            </td>
                            <td class="py-2 text-rosookh-textMuted">{{ $user->last_login_at?->diffForHumans() ?? 'لم يدخل بعد' }}</td>
                            <td class="py-2 text-rosookh-textMuted">{{ $user->created_at?->format('Y/m/d') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-4 text-center text-rosookh-textMuted">لا يوجد مستخدمون بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- بحاجة متابعة --}}
        @if ($dormantUsers->isNotEmpty())
            <div class="card p-6 space-y-3">
                <h2 class="font-heading text-lg text-rosookh-text">بحاجة متابعة (بلا دخول منذ 30 يوماً)</h2>
                <ul class="space-y-2 text-sm">
                    @foreach ($dormantUsers as $user)
                        <li class="flex items-center justify-between gap-4">
                            <span class="text-rosookh-text">{{ $user->name }} <span class="text-rosookh-textMuted">({{ $typeLabels[$user->type] ?? $user->type }})</span></span>
                            <span class="text-rosookh-textMuted">{{ $user->last_login_at?->diffForHumans() ?? 'لم يدخل أبداً' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-layouts.admin>
