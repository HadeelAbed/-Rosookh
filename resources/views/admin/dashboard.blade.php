<x-layouts.admin title="لوحة التحكم">
    <div class="space-y-5">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="stat-card">
                <p class="stat-label">إجمالي المستخدمين</p>
                <p class="stat-value">{{ $totalUsers }}</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">مستخدمون نشطون</p>
                <p class="stat-value">{{ $activeUsers }}</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">خطط نشطة</p>
                <p class="stat-value">{{ $activePlans }}</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">سور القرآن</p>
                <p class="stat-value">{{ $surahsCount }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="card p-6">
                <h2 class="font-heading text-base text-rosookh-text mb-5">المستخدمون حسب النوع</h2>
                <div class="space-y-4">
                    @foreach (['adult' => 'كبار', 'child' => 'أطفال', 'parent' => 'أولياء أمور', 'admin' => 'مديرون'] as $type => $label)
                        <div class="flex items-center gap-4">
                            <span class="w-24 text-xs text-rosookh-textMuted">{{ $label }}</span>
                            <div class="flex-1 h-2 rounded-full bg-rosookh-surface2 overflow-hidden">
                                <?php $count = $usersByType[$type] ?? 0; $percent = $totalUsers > 0 ? ($count / $totalUsers) * 100 : 0; ?>
                                <div class="h-full bg-rosookh-primary rounded-full" style="width: {{ $percent }}%"></div>
                            </div>
                            <span class="w-10 text-xs font-semibold text-rosookh-creamSoft text-left">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card p-6">
                <h2 class="font-heading text-base text-rosookh-text mb-5">إحصائيات الجلسات</h2>
                <div class="grid grid-cols-2 gap-3">
                    @foreach ([['إجمالي الجلسات', $totalSessions], ['مكتملة', $completedSessions], ['هذا الأسبوع', $thisWeekSessions], ['خطط مكتملة', $completedPlans]] as [$label, $value])
                        <div class="p-4 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40">
                            <p class="font-heading text-2xl text-rosookh-text">{{ $value }}</p>
                            <p class="text-xs text-rosookh-textMuted mt-1">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="p-5 border-b border-rosookh-border flex items-center justify-between">
                <h2 class="font-heading text-base text-rosookh-text">أحدث المستخدمين</h2>
                <a href="{{ route('admin.users.index') }}" class="text-xs text-rosookh-primary hover:underline">كل المستخدمين</a>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>المستخدم</th>
                            <th>البريد</th>
                            <th>النوع</th>
                            <th>الانضمام</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentUsers as $user)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="w-8 h-8 rounded-full bg-rosookh-surface2 border border-rosookh-border flex items-center justify-center text-xs font-bold text-rosookh-primary">{{ mb_substr($user->name, 0, 1) }}</span>
                                        <span class="text-rosookh-text">{{ $user->name }}</span>
                                    </div>
                                </td>
                                <td class="text-rosookh-textMuted">{{ $user->email }}</td>
                                <td>
                                    <span class="badge {{ $user->type === 'admin' ? 'badge-danger' : ($user->type === 'parent' ? 'badge-info' : ($user->type === 'child' ? 'badge-warning' : 'badge-primary')) }}">
                                        {{ $user->type }}
                                    </span>
                                </td>
                                <td class="text-rosookh-textMuted text-xs">{{ $user->created_at->diffForHumans() }}</td>
                                <td class="text-left"><a href="{{ route('admin.users.edit', $user) }}" class="text-xs text-rosookh-primary hover:underline">تعديل</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.admin>
