<x-layouts.admin>
    <div class="max-w-2xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-text">الأمان</h1>
            <p class="text-rosookh-textMuted">المصادقة الثنائية إلزامية لحسابات الإدارة.</p>
        </div>

        @if (session('error'))
            <div class="p-4 rounded-xl border border-rosookh-blush/30 bg-rosookh-blush/10 text-sm text-rosookh-blush" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if (session('success'))
            <div class="p-4 rounded-xl border border-rosookh-sage/30 bg-rosookh-sage/10 text-sm text-rosookh-sage" role="alert">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl border border-rosookh-blush/30 bg-rosookh-blush/10 text-sm text-rosookh-blush" role="alert">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card p-6 space-y-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-heading text-lg text-rosookh-text">تطبيق المصادقة (Google Authenticator / Authy)</h2>
                    <p class="text-sm text-rosookh-textMuted mt-1">
                        رمز من 6 أرقام يتغيّر كل 30 ثانية من تطبيق على هاتفك، ويعمل بدون إنترنت.
                    </p>
                </div>
                <span class="px-3 py-1 text-xs font-medium rounded-full {{ $totpEnabled ? 'badge badge-success' : 'badge badge-danger' }}">
                    {{ $totpEnabled ? 'مفعّل' : 'غير مفعّل' }}
                </span>
            </div>

            @if (! $totpEnabled && $pendingSecret)
                <div class="p-4 rounded-xl border border-rosookh-border bg-rosookh-bg/60 space-y-4">
                    <div class="space-y-1">
                        <p class="text-sm font-medium text-rosookh-text">1) افتح تطبيق المصادقة على هاتفك</p>
                        <p class="text-xs text-rosookh-textMuted">Google Authenticator، أو Microsoft Authenticator، أو Authy — كلها مجانية.</p>
                        <p class="text-xs text-rosookh-textMuted">اضغط زر <span class="font-mono">+</span> في التطبيق ثم اختر «مسح رمز QR» ووجّه الكاميرا إلى الرمز التالي:</p>
                    </div>

                    @if ($qrSvg)
                        <div class="bg-white p-3 rounded-xl w-fit mx-auto" role="img" aria-label="رمز QR لإعداد المصادقة الثنائية">
                            {!! $qrSvg !!}
                        </div>
                    @else
                        <p class="text-xs text-center text-rosookh-blush">تعذّر توليد رمز QR — استخدم المفتاح اليدوي أدناه.</p>
                    @endif

                    <div class="space-y-1">
                        <p class="text-xs text-center text-rosookh-textMuted">أو إن لم تعمل الكاميرا: «إدخال مفتاح الإعداد» (Enter setup key) والصق هذا المفتاح:</p>
                        <p class="font-mono text-center text-lg tracking-widest text-rosookh-primary break-all select-all">{{ $pendingSecret }}</p>
                    </div>

                    <div class="pt-3 border-t border-rosookh-border space-y-3">
                        <p class="text-sm font-medium text-rosookh-text">2) سيعرض التطبيق رقماً جديداً كل 30 ثانية — اكتب الرقم الظاهر الآن:</p>

                        <form method="POST" action="{{ route('admin.security.confirm') }}" class="flex flex-col sm:flex-row gap-3">
                            @csrf
                            <input type="text" name="code" class="input text-center tracking-[0.4em]" inputmode="numeric" maxlength="6" placeholder="000000" required>
                            <button type="submit" class="btn-primary whitespace-nowrap">تأكيد وتفعيل</button>
                        </form>
                    </div>
                </div>
            @endif

            @if (! $totpEnabled && ! $pendingSecret)
                <form method="POST" action="{{ route('admin.security.enable') }}">
                    @csrf
                    <button type="submit" class="btn-primary">تفعيل المصادقة الثنائية</button>
                </form>
            @endif

            @if ($totpEnabled)
                <div class="text-sm text-rosookh-textMuted space-y-2">
                    <p>مفعّلة منذ {{ auth()->user()->two_factor_confirmed_at?->format('Y/m/d') }}.</p>
                    <p>الرموز الاحتياطية المتبقية: {{ count(auth()->user()->two_factor_recovery_codes ?? []) }}</p>
                </div>
            @endif
        </div>

        <div class="card p-6 space-y-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-heading text-lg text-rosookh-text">رمز بالبريد الإلكتروني (الأسهل)</h2>
                    <p class="text-sm text-rosookh-textMuted mt-1">
                        بدون تطبيق: نرسل رمزاً من 6 أرقام إلى بريدك عند كل دخول، صالح 10 دقائق.
                    </p>
                </div>
                <span class="px-3 py-1 text-xs font-medium rounded-full {{ $emailEnabled ? 'badge badge-success' : 'badge badge-danger' }}">
                    {{ $emailEnabled ? 'مفعّل' : 'غير مفعّل' }}
                </span>
            </div>

            <p class="text-sm text-rosookh-text">
                البريد: <span class="font-mono" dir="ltr">{{ $maskedEmail }}</span>
            </p>

            @unless ($emailVerified)
                <p class="text-sm text-rosookh-blush">بريدك غير موثّق، ولا يمكن إرسال رموز إليه قبل التوثيق.</p>
            @endunless

            @if ($emailEnabled)
                <p class="text-xs text-rosookh-textMuted">لإيقاف رمز البريد أدخل كلمة المرور الحالية.</p>
                <form method="POST" action="{{ route('admin.security.email.disable') }}" class="flex flex-col sm:flex-row gap-3">
                    @csrf
                    <input type="password" name="password" class="input" placeholder="كلمة المرور الحالية" autocomplete="current-password" required>
                    <button type="submit" class="btn-outline whitespace-nowrap">إيقاف رمز البريد</button>
                </form>
            @else
                <p class="text-xs text-rosookh-textMuted">
                    التفعيل هنا يوقف تطبيق المصادقة (إن كان مفعّلاً) ويعتمد على البريد بدلاً منه.
                </p>
                <form method="POST" action="{{ route('admin.security.email') }}">
                    @csrf
                    <button type="submit" class="btn-secondary" @disabled(! $emailVerified)>تفعيل رمز البريد</button>
                </form>
            @endif
        </div>

        @if (! empty($recoveryCodes))
            <div class="card p-6 space-y-3 border border-rosookh-sage/30">
                <h2 class="font-heading text-lg text-rosookh-text">الرموز الاحتياطية</h2>
                <p class="text-sm text-rosookh-blush">احفظها الآن في مكان آمن — لن تُعرض مرة أخرى.</p>
                <div class="grid grid-cols-2 gap-2 font-mono text-sm">
                    @foreach ($recoveryCodes as $code)
                        <span class="px-3 py-2 rounded-lg bg-rosookh-bg border border-rosookh-border text-center select-all">{{ $code }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($totpEnabled)
            <div class="card p-6 space-y-5">
                <div class="space-y-3">
                    <h2 class="font-heading text-lg text-rosookh-text">توليد رموز احتياطية جديدة</h2>
                    <form method="POST" action="{{ route('admin.security.recovery') }}" class="flex flex-col sm:flex-row gap-3">
                        @csrf
                        <input type="password" name="password" class="input" placeholder="كلمة المرور الحالية" autocomplete="current-password" required>
                        <button type="submit" class="btn-secondary whitespace-nowrap">توليد</button>
                    </form>
                </div>

                <div class="pt-5 border-t border-rosookh-border space-y-3">
                    <h2 class="font-heading text-lg text-rosookh-blush">إيقاف المصادقة الثنائية</h2>
                    <p class="text-sm text-rosookh-textMuted">سيُطلب منك تفعيلها مجدداً قبل استخدام لوحة الإدارة.</p>
                    <form method="POST" action="{{ route('admin.security.disable') }}" class="flex flex-col sm:flex-row gap-3">
                        @csrf
                        <input type="password" name="password" class="input" placeholder="كلمة المرور الحالية" autocomplete="current-password" required>
                        <button type="submit" class="btn-outline whitespace-nowrap">إيقاف</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-layouts.admin>
