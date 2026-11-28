<x-layouts.adult>
    <div class="max-w-2xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-primary">الإعدادات</h1>
            <p class="text-rosookh-textMuted">تفضيلات حسابك</p>
        </div>

        @php $preferences = Auth::user()->preferences ?? []; @endphp

        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">الحساب</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-rosookh-textMuted">الاسم</dt>
                    <dd class="font-medium text-rosookh-text">{{ Auth::user()->name }}</dd>
                </div>
                <div>
                    <dt class="text-rosookh-textMuted">البريد الإلكتروني</dt>
                    <dd class="font-medium text-rosookh-text">{{ Auth::user()->email }}</dd>
                </div>
                <div>
                    <dt class="text-rosookh-textMuted">القارئ المفضل</dt>
                    <dd class="font-medium text-rosookh-text">{{ $preferences['reciter'] ?? 'الافتراضي' }}</dd>
                </div>
                <div>
                    <dt class="text-rosookh-textMuted">التنبيهات</dt>
                    <dd class="font-medium text-rosookh-text">{{ ($preferences['notifications'] ?? true) ? 'مفعّلة' : 'معطّلة' }}</dd>
                </div>
            </dl>
            <a href="{{ route('profile.edit') }}" class="btn-outline mt-6 inline-block">تعديل الملف الشخصي</a>
        </div>

        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">الأمان</h2>
            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-3">
                @csrf
                @method('PUT')

                @if (session('success'))
                    <p class="text-sm text-rosookh-primary">{{ session('success') }}</p>
                @endif

                <p class="text-sm text-rosookh-textMuted">لتغيير كلمة المرور أدخل كلمتك الحالية ثم الجديدة.</p>

                <div>
                    <label for="current_password" class="block text-sm mb-1">كلمة المرور الحالية</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input w-full">
                    @error('current_password')<p class="text-sm text-rosookh-blush mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="block text-sm mb-1">كلمة المرور الجديدة</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" class="input w-full">
                    @error('password')<p class="text-sm text-rosookh-blush mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm mb-1">تأكيد كلمة المرور</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input w-full">
                </div>

                <button type="submit" class="btn-outline">تحديث كلمة المرور</button>
            </form>
        </div>
    </div>
</x-layouts.adult>
