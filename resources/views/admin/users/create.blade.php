<x-layouts.admin>
    <div class="max-w-2xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-text">إضافة مستخدم</h1>
            <p class="text-rosookh-textMuted">إنشاء حساب جديد على المنصة</p>
        </div>

        @if ($errors->any())
            <div class="p-4 bg-rosookh-blush/10 border border-rosookh-blush/35 text-rosookh-blush rounded-lg" role="alert">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.users.store') }}" class="card p-6 space-y-5">
            @csrf

            <div class="input-group">
                <label for="name" class="label">الاسم</label>
                <input type="text" id="name" name="name" class="input" value="{{ old('name') }}" required>
            </div>

            <div class="input-group">
                <label for="email" class="label">البريد الإلكتروني</label>
                <input type="email" id="email" name="email" class="input" value="{{ old('email') }}" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="input-group">
                    <label for="password" class="label">كلمة المرور</label>
                    <input type="password" id="password" name="password" class="input" required autocomplete="new-password">
                </div>
                <div class="input-group">
                    <label for="password_confirmation" class="label">تأكيد كلمة المرور</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="input" required autocomplete="new-password">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="input-group">
                    <label for="type" class="label">النوع</label>
                    <select id="type" name="type" class="input">
                        @foreach (['adult' => 'كبير', 'child' => 'طفل', 'parent' => 'ولي أمر', 'admin' => 'مدير'] as $value => $label)
                            <option value="{{ $value }}" {{ old('type') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="input-group">
                    <label for="roles" class="label">الأدوار</label>
                    <select id="roles" name="roles[]" class="input" multiple size="4">
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" {{ in_array($role->name, old('roles', [])) ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-3">
                <input type="checkbox" name="is_active" value="1" class="w-4 h-4" {{ old('is_active', true) ? 'checked' : '' }}>
                <span class="text-sm text-rosookh-text">الحساب نشط</span>
            </label>

            <label class="flex items-center gap-3">
                <input type="checkbox" name="verify_email" value="1" class="w-4 h-4" {{ old('verify_email', true) ? 'checked' : '' }}>
                <span class="text-sm text-rosookh-text">البريد موثّق (بدون رسالة تاكيد)</span>
            </label>

            <div class="flex items-center gap-3">
                <button type="submit" class="btn-primary">حفظ</button>
                <a href="{{ route('admin.users.index') }}" class="btn-outline">إلغاء</a>
            </div>
        </form>
    </div>
</x-layouts.admin>
