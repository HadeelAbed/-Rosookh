<x-layouts.admin>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-text">إدارة المستخدمين</h1>
                <p class="text-rosookh-textMuted">{{ $users->count() }} مستخدم</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="btn-primary">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                إضافة مستخدم
            </a>
        </div>

        <!-- Filters -->
        <div class="card p-4">
            <div class="flex flex-wrap gap-4">
                <select id="role-filter" class="input w-auto">
                    <option value="">كل الأدوار</option>
                    <option value="admin">مدير</option>
                    <option value="adult">كبار</option>
                    <option value="child">أطفال</option>
                    <option value="parent">أولياء أمور</option>
                </select>
                <select id="status-filter" class="input w-auto">
                    <option value="">كل الحالات</option>
                    <option value="active">نشط</option>
                    <option value="inactive">غير نشط</option>
                </select>
                <input type="text" id="search-input" class="input flex-1 min-w-[200px]" placeholder="ابحث بالاسم أو البريد...">
            </div>
        </div>

        <!-- Users Table -->
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-right text-rosookh-textMuted border-b border-rosookh-border">
                            <th class="px-4 py-3">المستخدم</th>
                            <th class="px-4 py-3">الدور</th>
                            <th class="px-4 py-3">الحالة</th>
                            <th class="px-4 py-3">آخر دخول</th>
                            <th class="px-4 py-3">التسجيل</th>
                            <th class="px-4 py-3">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rosookh-border" id="users-tbody">
                        @foreach ($users as $user)
                            <tr class="hover:bg-rosookh-bg/60" data-role="{{ $user->type }}" data-status="{{ $user->is_active ? 'active' : 'inactive' }}">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-rosookh-surface2 flex items-center justify-center">
                                            <span class="text-rosookh-textMuted font-medium">{{ $user->name[0] }}</span>
                                        </div>
                                        <div>
                                            <p class="font-medium text-rosookh-text">{{ $user->name }}</p>
                                            <p class="text-sm text-rosookh-textMuted">{{ $user->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full
                                        @if($user->type === 'admin') badge badge-danger
                                        @elseif($user->type === 'parent') badge badge-warning
                                        @elseif($user->type === 'child') badge badge-warning
                                        @else badge badge-info @endif">
                                        {{ $user->type === 'admin' ? 'مدير' : ($user->type === 'parent' ? 'ولي أمر' : ($user->type === 'child' ? 'طفل' : 'كبير')) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full
                                        @if($user->is_active) badge badge-success
                                        @else badge @endif">
                                        {{ $user->is_active ? 'نشط' : 'غير نشط' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-rosookh-textMuted">
                                    {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'لم يسجل دخول' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-rosookh-textMuted">
                                    {{ $user->created_at->format('Y/m/d') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="p-2 text-rosookh-textMuted hover:text-rosookh-sage hover:bg-rosookh-sage/10 rounded-lg transition-colors" title="تعديل">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </a>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم؟')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 text-rosookh-textMuted hover:text-rosookh-blush hover:bg-rosookh-blush/10 rounded-lg transition-colors" title="حذف">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-4 py-3 border-t border-rosookh-border">
                {{ $users->links() }}
            </div>
        </div>
    </div>
</x-layouts.admin>
