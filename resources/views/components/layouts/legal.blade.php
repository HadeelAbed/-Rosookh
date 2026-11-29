@props(['title'])

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — {{ config('app.name', 'رُسوخ') }}</title>
    <meta name="robots" content="index, follow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Alexandria:wght@500;600;700&family=Amiri+Quran&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="antialiased theme-pastel">
    <header class="site-header">
        <div class="max-w-5xl mx-auto px-4 sm:px-6">
            <div class="flex items-center justify-between h-[4.25rem] gap-4">
                <a href="{{ route('home') }}" class="brand">
                    <span class="brand-mark">
                        <x-brand-mark />
                    </span>
                    <span class="leading-tight">
                        <span class="brand-name block">رُسوخ</span>
                        <span class="brand-sub block">رحلتك في حفظ القرآن</span>
                    </span>
                </a>

                <a href="{{ route('home') }}" class="btn btn-secondary btn-sm">العودة للرئيسية</a>
            </div>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
        <span class="eyebrow">رُسوخ</span>
        <h1 class="page-title mt-2.5">{{ $title }}</h1>
        <p class="lede mt-3">آخر تحديث: {{ now()->format('Y/m/d') }}</p>

        <div class="mt-9 space-y-7">
            {{ $slot }}
        </div>
    </main>

    <footer class="border-t border-rosookh-border py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-[0.8125rem] text-rosookh-textMuted">
            <p>&copy; {{ date('Y') }} رُسوخ. جميع الحقوق محفوظة.</p>
            <div class="flex items-center gap-4">
                <a href="{{ route('legal.privacy') }}" class="hover:text-rosookh-text">سياسة الخصوصية</a>
                <a href="{{ route('legal.terms') }}" class="hover:text-rosookh-text">شروط الاستخدام</a>
            </div>
        </div>
    </footer>
</body>
</html>
