<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نسيت كلمة المرور - {{ config('app.name', 'رُسوخ') }}</title>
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
            <p class="text-rosookh-textMuted mt-2">استعد حسابك خلال دقيقة</p>
        </div>

        <div class="card p-8">
            <h2 class="text-2xl font-heading text-rosookh-text text-center mb-2">نسيت كلمة المرور؟</h2>
            <p class="text-sm text-rosookh-textMuted text-center mb-6">أدخل بريدك الإلكتروني وسنرسل لك رابط إعادة التعيين.</p>

            @if (session('status'))
                <div class="mb-6 p-4 bg-rosookh-leaf/10 border border-rosookh-leaf/30 text-rosookh-leaf rounded-lg" role="alert">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 p-4 bg-rosookh-blush/10 border border-rosookh-blush/35 text-rosookh-blush rounded-lg" role="alert">
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
                @csrf
                <div class="input-group">
                    <label for="email" class="label">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" class="input" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="ahmed@example.com">
                </div>

                <button type="submit" class="btn-primary btn-lg w-full">إرسال رابط الاستعادة</button>
            </form>

            <p class="mt-6 text-center text-rosookh-textMuted">
                <a href="{{ route('login') }}" class="text-rosookh-primary font-medium hover:underline">العودة لتسجيل الدخول</a>
            </p>
        </div>
    </div>
</body>
</html>
