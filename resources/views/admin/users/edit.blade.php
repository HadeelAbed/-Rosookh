<x-layouts.admin>
    <div class="max-w-2xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-text">تعديل مستخدم</h1>
            <p class="text-rosookh-textMuted">{{ $user->email }}</p>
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

        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="input-group">
                <label for="name" class="label">الاسم</label>
                <input type="text" id="name" name="name" class="input" value="{{ old('name', $user->name) }}" required>
            </div>

            <div class="input-group">
                <label for="email" class="label">البريد الإلكتروني</label>
                <input type="email" id="email" name="email" class="input" value="{{ old('email', $user->email) }}" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="input-group">
                    <label for="password" class="label">كلمة مرور جديدة (اختياري)</label>
                    <input type="password" id="password" name="password" class="input" autocomplete="new-password">
                </div>
                <div class="input-group">
                    <label for="password_confirmation" class="label">تأكيد كلمة المرور</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="input" autocomplete="new-password">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="input-group">
                    <label for="type" class="label">النوع</label>
                    <select id="type" name="type" class="input">
                        @foreach (['adult' => 'كبير', 'child' => 'طفل', 'parent' => 'ولي أمر', 'admin' => 'مدير'] as $value => $label)
                            <option value="{{ $value }}" {{ old('type', $user->type) === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="input-group">
                    <label for="roles" class="label">الأدوار</label>
                    <select id="roles" name="roles[]" class="input" multiple size="4">
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" {{ in_array($role->name, old('roles', $user->getRoleNames()->all())) ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-3">
                <input type="checkbox" name="is_active" value="1" class="w-4 h-4" {{ old('is_active', $user->is_active) ? 'checked' : '' }}>
                <span class="text-sm text-rosookh-text">الحساب نشط</span>
            </label>

            <label class="flex items-center gap-3">
                <input type="checkbox" name="verify_email" value="1" class="w-4 h-4" {{ old('verify_email', $user->email_verified_at !== null) ? 'checked' : '' }}>
                <span class="text-sm text-rosookh-text">البريد موثّق (يسمح بالدخول بلا رسالة تاكيد)</span>
            </label>

            <div class="flex items-center gap-3">
                <button type="submit" class="btn-primary">حفظ التغييرات</button>
                <a href="{{ route('admin.users.index') }}" class="btn-outline">إلغاء</a>
            </div>
        </form>
    </div>
</x-layouts.admin>
