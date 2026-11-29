<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعادة تعيين كلمة المرور - {{ config('app.name', 'رُسوخ') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Alexandria:wght@500;600;700&family=Amiri+Quran&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-rosookh-bg min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full">
        <div class="text-center mb-8">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2">
                <span class="text-4xl">🌱</span>
                <span class="text-3xl font-heading text-rosookh-primary">رُسوخ</span>
            </a>
            <p class="text-rosookh-textMuted mt-2">اختر كلمة مرور جديدة</p>
        </div>

        <div class="card p-8">
            <h2 class="text-2xl font-heading text-rosookh-text text-center mb-6">كلمة مرور جديدة</h2>

            @if ($errors->any())
                <div class="mb-6 p-4 bg-rosookh-blush/10 border border-rosookh-blush/35 text-rosookh-blush rounded-lg" role="alert">
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
                @csrf
                @method('POST')
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div class="input-group">
                    <label for="email" class="label">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" class="input" value="{{ old('email', $request->email) }}" required autocomplete="email">
                </div>

                <div class="input-group">
                    <label for="password" class="label">كلمة المرور الجديدة</label>
                    <input type="password" id="password" name="password" class="input" required autocomplete="new-password" placeholder="••••••••">
                </div>

                <div class="input-group">
                    <label for="password_confirmation" class="label">تأكيد كلمة المرور</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="input" required autocomplete="new-password" placeholder="••••••••">
                </div>

                <button type="submit" class="btn-primary btn-lg w-full">حفظ كلمة المرور</button>
            </form>

            <p class="mt-6 text-center text-rosookh-textMuted">
                <a href="{{ route('login') }}" class="text-rosookh-primary font-medium hover:underline">العودة لتسجيل الدخول</a>
            </p>
        </div>
    </div>
</body>
</html>
