<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>التحقق بخطوتين — {{ config('app.name', 'رُسوخ') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Alexandria:wght@500;600;700&family=Amiri+Quran&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen antialiased">
    @php $isEmail = ($method ?? 'totp') === 'email'; @endphp

    <div class="min-h-screen flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md">
            <a href="{{ route('home') }}" class="brand justify-center mb-8">
                <span class="brand-mark">
                    <x-brand-mark />
                </span>
                <span class="leading-tight">
                    <span class="brand-name block">رُسوخ</span>
                    <span class="brand-sub block">رحلتك في حفظ القرآن</span>
                </span>
            </a>

            <div class="card p-7 sm:p-8">
                <h1 class="font-heading text-2xl font-bold text-rosookh-text">التحقق بخطوتين</h1>
                <p class="lede text-sm mt-1 mb-6">
                    {{ $isEmail
                        ? 'أرسلنا رمزاً من 6 أرقام إلى بريدك. أدخله لإكمال الدخول.'
                        : 'أدخل الرمز المكوّن من 6 أرقام من تطبيق المصادقة.' }}
                </p>

                @if ($isEmail && $maskedEmail)
                    <p class="text-sm text-rosookh-textMuted mb-5">
                        البريد: <span class="font-mono" dir="ltr">{{ $maskedEmail }}</span>
                    </p>
                @endif

                @if (session('status'))
                    <div class="mb-5 p-4 rounded-xl border border-rosookh-sage/30 bg-rosookh-sage/10 text-sm text-rosookh-sage" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-4 rounded-xl border border-rosookh-blush/30 bg-rosookh-blush/10 text-sm text-rosookh-blush" role="alert">
                        <ul class="space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-5">
                    @csrf

                    <div class="input-group">
                        <label for="code" class="label">رمز التحقق</label>
                        <input type="text" id="code" name="code" class="input text-center tracking-[0.5em] text-lg"
                               inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus
                               placeholder="000000">
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-full">تحقق ودخول</button>
                </form>

                @if ($isEmail)
                    <form method="POST" action="{{ route('two-factor.resend') }}" class="mt-4">
                        @csrf
                        <button type="submit" class="btn btn-secondary w-full">إرسال رمز جديد</button>
                    </form>

                    <p class="mt-4 text-xs text-rosookh-textMuted text-center">
                        لم يصل الرمز؟ تحقق من مجلد «الرسائل غير المرغوبة». الرمز صالح 10 دقائق.
                    </p>
                @else
                    <details class="mt-6">
                        <summary class="text-sm text-rosookh-primary cursor-pointer">استخدم رمزاً احتياطياً بدلاً من ذلك</summary>

                        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4 mt-4">
                            @csrf

                            <div class="input-group">
                                <label for="recovery_code" class="label">رمز احتياطي</label>
                                <input type="text" id="recovery_code" name="recovery_code" class="input" autocomplete="off" placeholder="ABCDEF-123456">
                            </div>

                            <button type="submit" class="btn btn-secondary w-full">دخول بالرمز الاحتياطي</button>
                        </form>
                    </details>
                @endif

                <p class="mt-6 text-center">
                    <a href="{{ route('login') }}" class="text-sm text-rosookh-textMuted hover:underline">العودة لتسجيل الدخول</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
