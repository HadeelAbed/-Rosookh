<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'رُسوخ') }} — {{ $title ?? 'ولي الأمر' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://verses.quran.com" crossorigin>
    <link rel="dns-prefetch" href="https://verses.quran.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Alexandria:wght@500;600;700&family=Amiri+Quran&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen antialiased">
    <header class="site-header">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-4">
                <a href="{{ route('parent.dashboard') }}" class="brand">
                    <span class="brand-mark">
                        <x-brand-mark />
                    </span>
                    <span class="leading-tight">
                        <span class="brand-name block">رُسوخ</span>
                        <span class="brand-sub block">متابعة ولي الأمر</span>
                    </span>
                </a>

                <nav class="hidden md:flex items-center gap-7">
                    <a href="{{ route('parent.dashboard') }}" class="nav-link {{ request()->routeIs('parent.dashboard') ? 'is-active' : '' }}">الأبناء</a>
                    <a href="{{ route('parent.children.index') }}" class="nav-link {{ request()->routeIs('parent.children.*') ? 'is-active' : '' }}">إدارة الربط</a>
                    <a href="{{ route('parent.recording-sheet') }}" class="nav-link {{ request()->routeIs('parent.recording-sheet') ? 'is-active' : '' }}">ورقة التسجيل</a>
                </nav>

                <details class="relative md:hidden">
                    <summary class="flex h-11 w-11 cursor-pointer list-none items-center justify-center rounded-xl border border-rosookh-border bg-white text-rosookh-primary" aria-label="فتح القائمة">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </summary>
                    <nav class="absolute left-1/2 z-50 mt-2 w-52 -translate-x-1/2 rounded-2xl border border-rosookh-border bg-rosookh-surface p-1.5 shadow-elevation-2" aria-label="التنقل على الجوال">
                        @foreach ([
                            ['parent.dashboard', 'الأبناء'],
                            ['parent.children.index', 'إدارة الربط'],
                            ['parent.recording-sheet', 'ورقة التسجيل'],
                            ['profile.edit', 'الملف الشخصي'],
                        ] as [$mobileRoute, $mobileLabel])
                            <a href="{{ route($mobileRoute) }}" class="block rounded-lg px-3 py-2 text-sm text-rosookh-text hover:bg-rosookh-bgDeep {{ request()->routeIs(str_replace('.index', '.*', $mobileRoute)) ? 'bg-rosookh-surface2 font-semibold' : '' }}">{{ $mobileLabel }}</a>
                        @endforeach
                    </nav>
                </details>

                <details class="relative">
                    <summary class="flex items-center gap-2 cursor-pointer list-none px-2 py-1 rounded-xl hover:bg-rosookh-bgDeep">
                        <span class="w-8 h-8 rounded-full bg-rosookh-surface2 border border-rosookh-border flex items-center justify-center text-sm font-bold text-rosookh-primary">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                        <span class="hidden sm:block text-sm text-rosookh-text">{{ Auth::user()->name }}</span>
                        <svg class="w-4 h-4 text-rosookh-textMuted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </summary>
                    <div class="absolute left-0 mt-2 w-48 card p-1.5 z-50">
                        <a href="{{ route('parent.recording-sheet') }}" class="block px-3 py-2 text-sm text-rosookh-text rounded-lg hover:bg-rosookh-bgDeep">ورقة التسجيل</a>
                        <a href="{{ route('profile.edit') }}" class="block px-3 py-2 text-sm text-rosookh-text rounded-lg hover:bg-rosookh-bgDeep">الملف الشخصي</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-right px-3 py-2 text-sm text-rosookh-blush rounded-lg hover:bg-rosookh-bgDeep">تسجيل الخروج</button>
                        </form>
                    </div>
                </details>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" role="main">
        @if (session('success'))
            <div class="mb-6 p-4 rounded-xl border border-rosookh-leaf/30 bg-rosookh-leaf/10 text-rosookh-leaf" role="alert">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-6 p-4 rounded-xl border border-rosookh-blush/30 bg-rosookh-blush/10 text-rosookh-blush" role="alert">{{ session('error') }}</div>
        @endif
        @if (request('verified'))
            <div class="mb-6 p-4 rounded-xl border border-rosookh-leaf/30 bg-rosookh-leaf/10 text-rosookh-leaf" role="alert">تم تأكيد بريدك الإلكتروني 🌿 أهلاً بك في رُسوخ.</div>
        @endif
        {{ $slot }}
    </main>

    <footer class="border-t border-rosookh-border mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <p class="text-center text-sm text-rosookh-textMuted">&copy; {{ date('Y') }} رُسوخ — رحلتك في حفظ القرآن</p>
        </div>
    </footer>

    <x-feedback-widget />

    @stack('scripts')
</body>
</html>
