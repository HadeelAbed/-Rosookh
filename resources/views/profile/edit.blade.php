<x-dynamic-component :component="'layouts.' . (Auth::user()->type ?? 'adult')">
    <div class="max-w-2xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-primary">الملف الشخصي</h1>
            <p class="text-rosookh-textMuted">بيانات حسابك في رُسوخ</p>
        </div>

        <div class="card p-6 space-y-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full bg-rosookh-primary/10 flex items-center justify-center text-xl font-medium text-rosookh-primary">
                    {{ mb_substr(Auth::user()->name, 0, 1) }}
                </div>
                <div>
                    <p class="font-medium text-rosookh-text">{{ Auth::user()->name }}</p>
                    <p class="text-sm text-rosookh-textMuted">{{ Auth::user()->email }}</p>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-rosookh-border">
                <div>
                    <dt class="text-sm text-rosookh-textMuted">نوع الحساب</dt>
                    <dd class="font-medium text-rosookh-text">
                        {{ ['adult' => 'كبير', 'child' => 'طفل', 'parent' => 'ولي أمر', 'admin' => 'مدير'][Auth::user()->type] ?? Auth::user()->type }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-rosookh-textMuted">تاريخ التسجيل</dt>
                    <dd class="font-medium text-rosookh-text">{{ Auth::user()->created_at?->format('Y/m/d') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-rosookh-textMuted">البريد مؤكد</dt>
                    <dd class="font-medium text-rosookh-text">{{ Auth::user()->hasVerifiedEmail() ? 'نعم' : 'لا' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-rosookh-textMuted">آخر دخول</dt>
                    <dd class="font-medium text-rosookh-text">{{ Auth::user()->last_login_at?->diffForHumans() ?? '—' }}</dd>
                </div>
            </dl>
        </div>

        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">تغيير كلمة المرور</h2>
            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                @if (session('success'))
                    <p class="text-sm text-rosookh-primary">{{ session('success') }}</p>
                @endif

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

        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-4">الخروج</h2>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-outline text-rosookh-blush border-rosookh-blush/35">تسجيل الخروج</button>
            </form>
        </div>
    </div>
</x-dynamic-component>
