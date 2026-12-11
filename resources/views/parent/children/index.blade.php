<x-layouts.parent title="إدارة الربط">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <span class="eyebrow">حسابات الأبناء</span>
                <h1 class="page-title mt-2">إدارة الربط</h1>
                <p class="lede text-sm mt-2">اربط حساب طفل مسجّل لمتابعة حفظه وتقدمه، أو ألغِ الربط في أي وقت.</p>
            </div>
            <a href="{{ route('parent.dashboard') }}" class="btn btn-secondary">لوحة الأبناء</a>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl border border-rosookh-blush/30 bg-rosookh-blush/10 text-sm text-rosookh-blush" role="alert">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-1">إنشاء حساب طفل جديد</h2>
            <p class="text-sm text-rosookh-textMuted mb-4">أنشئ حساباً لطفلك وبهذه البيانات يدخل إلى الموقع. يمكنك تغييرها لاحقاً من صفحة الطفل.</p>

            <form method="POST" action="{{ route('parent.children.create') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @csrf
                <div>
                    <label for="nickname" class="label">اسم الطفل المستعار</label>
                    <input id="nickname" name="nickname" type="text" value="{{ old('nickname') }}" class="input" placeholder="بطلنا الصغير" maxlength="50" required>
                    @error('nickname')<p class="helper-text text-rosookh-blush mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="birth_year" class="label">سنة الميلاد</label>
                    <input id="birth_year" name="birth_year" type="number" value="{{ old('birth_year') }}" class="input" min="{{ now()->year - 15 }}" max="{{ now()->year - 4 }}" placeholder="{{ now()->year - 9 }}" required>
                    @error('birth_year')<p class="helper-text text-rosookh-blush mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="gender" class="label">الجنس</label>
                    <select id="gender" name="gender" class="input">
                        <option value="female" @selected(old('gender') === 'female')>بنت</option>
                        <option value="male" @selected(old('gender') === 'male')>ولد</option>
                    </select>
                    @error('gender')<p class="helper-text text-rosookh-blush mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="child_email" class="label">بريد الدخول</label>
                    <input id="child_email" name="email" type="email" value="{{ old('email') }}" class="input" placeholder="child@example.com" required>
                    @error('email')<p class="helper-text text-rosookh-blush mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="child_password" class="label">كلمة المرور</label>
                    <input id="child_password" name="password" type="password" class="input" autocomplete="new-password" minlength="6" placeholder="6 أحرف على الأقل" required>
                    @error('password')<p class="helper-text text-rosookh-blush mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="child_password_confirmation" class="label">تأكيد كلمة المرور</label>
                    <input id="child_password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password" minlength="6" required>
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="btn btn-primary">إنشاء الحساب وربطه</button>
                </div>
            </form>
        </div>

        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-1">ربط حساب طفل مسجّل</h2>
            <p class="text-sm text-rosookh-textMuted mb-4">أدخل البريد الإلكتروني المستخدم في حساب الطفل وكلمة سرّه، حتى يتأكد أن الحساب لك.</p>

            <form method="POST" action="{{ route('parent.children.store') }}" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto_auto] gap-3 items-end">
                @csrf
                <div>
                    <label for="email" class="label">البريد الإلكتروني</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" placeholder="child@example.com" required>
                    @error('email')
                        <p class="helper-text text-rosookh-blush mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="link_child_password" class="label">كلمة سر الطفل</label>
                    <input id="link_child_password" name="child_password" type="password" class="input" autocomplete="off" required>
                    @error('child_password')
                        <p class="helper-text text-rosookh-blush mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="relationship" class="label">صلة القرابة</label>
                    <select id="relationship" name="relationship" class="input">
                        <option value="father">أب</option>
                        <option value="mother">أم</option>
                        <option value="guardian" selected>ولي أمر</option>
                        <option value="teacher">معلّم</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">ربط الحساب</button>
            </form>
        </div>

        @if ($pending->count() > 0)
            <div class="space-y-3">
                <h2 class="font-heading text-lg text-rosookh-text">طلبات بانتظار الموافقة</h2>
                @foreach ($pending as $child)
                    <div class="card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-rosookh-primary/30">
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-full bg-rosookh-surface2 border border-rosookh-border flex items-center justify-center text-xl">
                                {{ $child->childProfile?->avatar_id ?? '🌱' }}
                            </span>
                            <div>
                                <p class="font-medium text-rosookh-text">{{ $child->childProfile?->nickname ?? $child->name }}</p>
                                <p class="text-xs text-rosookh-textMuted">{{ $child->email }}</p>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('parent.children.approve', $child) }}">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm">قبول</button>
                            </form>
                            <form method="POST" action="{{ route('parent.children.reject', $child) }}">
                                @csrf
                                <button type="submit" class="btn btn-secondary btn-sm">رفض</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="space-y-3">
            <h2 class="font-heading text-lg text-rosookh-text">الحسابات المرتبطة ({{ $children->count() }})</h2>

            @forelse ($children as $child)
                <div class="card p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <span class="w-12 h-12 rounded-full bg-rosookh-surface2 border border-rosookh-border flex items-center justify-center text-xl">
                                {{ $child->childProfile?->avatar_id ?? mb_substr($child->childProfile?->nickname ?? $child->name, 0, 1) }}
                            </span>
                            <div>
                                <p class="font-medium text-rosookh-text">{{ $child->childProfile?->nickname ?? $child->name }}</p>
                                <p class="text-sm text-rosookh-textMuted">
                                    {{ $child->childProfile?->getAge() ?? '؟' }} سنوات • {{ $child->childProfile?->getLevelName() ?? 'بذرة 🌱' }}
                                    • {{ $child->childProfile?->total_stars ?? 0 }} ⭐
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('parent.child.show', $child) }}" class="btn btn-sm btn-primary">الملف</a>
                            <a href="{{ route('parent.child.progress', $child) }}" class="btn btn-sm btn-outline">التقدم</a>
                            <form method="POST" action="{{ route('parent.children.revoke', $child) }}" onsubmit="return confirm('إلغاء ربط هذا الحساب؟');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-ghost text-rosookh-blush">إلغاء الربط</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card p-10 text-center">
                    <h3 class="font-heading text-lg text-rosookh-text">لا توجد حسابات مرتبطة بعد</h3>
                    <p class="lede text-sm mt-2">أضف بريد حساب الطفل في النموذج أعلاه ليظهر هنا مع تقدمه.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.parent>
