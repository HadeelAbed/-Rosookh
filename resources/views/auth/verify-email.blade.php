<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأكيد البريد الإلكتروني - {{ config('app.name', 'رُسوخ') }}</title>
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
        </div>

        <div class="card p-8">
            <h2 class="text-2xl font-heading text-rosookh-text text-center mb-3">تأكيد بريدك الإلكتروني</h2>
            <p class="text-sm text-rosookh-textMuted text-center mb-6">
                أرسلنا رابط تأكيد إلى <strong class="text-rosookh-text" dir="ltr">{{ Auth::user()->email }}</strong>.
                افتح الرابط لإكمال التسجيل، ولا تنسَ تفقد مجلد الرسائل غير المرغوبة (Spam)، وإن لم يصلك يمكنك طلب رابط جديد.
            </p>

            @if (session('status') === 'verification-link-sent')
                <div class="mb-6 p-4 bg-rosookh-leaf/10 border border-rosookh-leaf/30 text-rosookh-leaf rounded-lg" role="alert">
                    تم إرسال رابط تأكيد جديد إلى بريدك الإلكتروني.
                </div>
            @endif

            @if (app()->isLocal() && config('mail.default') === 'log')
                <div class="mb-6 p-4 bg-rosookh-surface2 border border-rosookh-border text-rosookh-textMuted rounded-lg text-xs leading-relaxed" role="note">
                    بيئة التطوير: البريد يُسجَّل ولا يُرسَل فعلياً. افتح <span dir="ltr">storage/logs/laravel.log</span> وابحث عن «verification.verify» لنسخ رابط التأكيد، أو اضبط SMTP في ملف <span dir="ltr">.env</span>.
                </div>
            @endif

            <form method="POST" action="{{ route('verification.send') }}" class="space-y-3">
                @csrf
                <button type="submit" class="btn-primary w-full">إعادة إرسال رابط التأكيد</button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="btn-outline w-full">تسجيل الخروج</button>
            </form>
        </div>
    </div>
</body>
</html>
