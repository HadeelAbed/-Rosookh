<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>تسجيل الدخول — {{ config('app.name', 'رُسوخ') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&family=Almarai:wght@300;400;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen antialiased">
    <div class="min-h-screen grid lg:grid-cols-2">
        {{-- Visual side --}}
        <div class="relative hidden lg:flex flex-col items-center justify-center gap-8 p-10 bg-rosookh-bgDeep border-l border-rosookh-border overflow-hidden">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <div class="absolute -top-24 right-0 w-96 h-96 rounded-full bg-rosookh-primary/10 blur-3xl"></div>
                <div class="absolute bottom-0 left-0 w-80 h-80 rounded-full bg-rosookh-leaf/10 blur-3xl"></div>
            </div>
            <div class="arch w-[22rem] aspect-[4/5] flex flex-col items-center justify-end pb-10 relative">
                <img src="{{ asset('images/mascot.jpg') }}" alt="برعم رُسوخ" class="w-60 h-60 rounded-full object-cover"
                     style="-webkit-mask-image: radial-gradient(circle, #000 60%, transparent 78%); mask-image: radial-gradient(circle, #000 60%, transparent 78%);">
            </div>
            <p class="relative text-sm text-rosookh-textMuted text-center max-w-xs leading-relaxed">
                آية واحدة تكفي لتستعيد سكينتك.<br>أكمل من حيث توقفت.
            </p>
        </div>

        {{-- Form side --}}
        <div class="flex items-center justify-center px-4 sm:px-8 py-12">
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
                    <h1 class="font-heading text-2xl font-bold text-rosookh-text">أهلاً بعودتك</h1>
                    <p class="lede text-sm mt-1 mb-6">أكمل رحلتك من حيث توقفت.</p>

                    @if ($errors->any())
                        <div class="mb-5 p-4 rounded-xl border border-rosookh-blush/30 bg-rosookh-blush/10 text-sm text-rosookh-blush" role="alert">
                            <ul class="space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="space-y-5">
                        @csrf

                        <div class="input-group">
                            <label for="email" class="label">البريد الإلكتروني</label>
                            <input type="email" id="email" name="email" class="input" value="{{ old('email') }}" required autocomplete="email" placeholder="name@example.com" autofocus>
                        </div>

                        <div class="input-group">
                            <div class="flex items-center justify-between">
                                <label for="password" class="label mb-0">كلمة المرور</label>
                                <a href="{{ route('password.request') }}" class="text-xs text-rosookh-primary hover:underline">نسيت كلمة المرور؟</a>
                            </div>
                            <input type="password" id="password" name="password" class="input" required autocomplete="current-password" placeholder="••••••••">
                        </div>

                        <label class="flex items-center gap-2.5 text-sm text-rosookh-textMuted cursor-pointer">
                            <input type="checkbox" name="remember" id="remember" class="w-4 h-4 rounded border-rosookh-border bg-transparent accent-[#C9B27A]">
                            تذكرني
                        </label>

                        <button type="submit" class="btn btn-primary btn-lg w-full">دخول</button>
                    </form>

                    <p class="mt-5 text-center text-xs text-rosookh-textMuted leading-relaxed">
                        هل أنت من الأبناء؟ اطلب من ولي أمرك بريد الدخول وكلمة المرور من صفحتك في لوحة ولي الأمر.
                    </p>

                    <p class="mt-6 text-center text-sm text-rosookh-textMuted">
                        ليس لديك حساب؟
                        <a href="{{ route('register') }}" class="text-rosookh-primary font-semibold hover:underline">أنشئ حساباً جديداً</a>
                    </p>
                </div>

                <div class="mt-6 p-4 rounded-xl border border-rosookh-border bg-rosookh-surface/60">
                    <p class="text-xs text-rosookh-textMuted text-center mb-3">دخول سريع للتجربة:</p>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="fillDemo('adult')">مستخدم كبار</button>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="fillDemo('parent')">ولي أمر</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function fillDemo(type) {
            document.getElementById('email').value = type === 'adult' ? 'adult@demo.com' : 'parent@demo.com';
            document.getElementById('password').value = 'password123';
        }
    </script>
</body>
</html>
