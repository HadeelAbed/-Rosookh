<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'رُسوخ') }} — لوحة الإدارة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Alexandria:wght@500;600;700&family=Amiri+Quran&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen antialiased">
    <div class="flex min-h-screen">
        <aside class="hidden lg:flex flex-col w-64 shrink-0 bg-rosookh-bgDeep border-l border-rosookh-border p-4 gap-1.5" aria-label="القائمة الجانبية">
            <a href="{{ route('admin.dashboard') }}" class="brand px-2 py-3 mb-2">
                <span class="brand-mark">
                    <x-brand-mark />
                </span>
                <span class="leading-tight">
                    <span class="brand-name block">رُسوخ</span>
                    <span class="brand-sub block">لوحة الإدارة</span>
                </span>
            </a>

            @php
                $adminLinks = [
                    ['admin.dashboard', 'لوحة التحكم', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
                    ['admin.users.index', 'المستخدمون', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197'],
                    ['admin.surahs.index', 'السور والآيات', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                    ['admin.recitations.index', 'التلاوات', 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5z'],
                    ['admin.reports.index', 'التقارير', 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                    ['admin.feedback.index', 'آراء المستخدمين', 'M8 10h8m-8 4h5m-1.5 6.5L21 21l-1.4-4.2A8 8 0 104.5 19.6z'],
                    ['admin.security.index', 'الأمان', 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
                    ['admin.recording-sheet', 'أصوات الحكايات', 'M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z'],
                    ['admin.settings.index', 'الإعدادات', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z'],
                    ['admin.system.index', 'النظام والتحديث', 'M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01'],
                ];
            @endphp

            @foreach ($adminLinks as [$route, $label, $path])
                @php $active = request()->routeIs($route) || request()->routeIs(str_replace('.index', '.*', $route)); @endphp
                <a href="{{ route($route) }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-colors {{ $active ? 'bg-rosookh-surface text-rosookh-text border border-rosookh-border' : 'text-rosookh-sage border border-transparent hover:bg-rosookh-bgDeep hover:text-rosookh-text' }}">
                    <svg class="w-5 h-5 {{ $active ? 'text-rosookh-primary' : '' }}" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                    <span>{{ $label }}</span>
                </a>
            @endforeach

            <div class="mt-auto pt-4 border-t border-rosookh-border">
                <div class="flex items-center gap-3 px-2 py-2">
                    <span class="w-9 h-9 rounded-full bg-rosookh-surface2 border border-rosookh-border flex items-center justify-center text-sm font-bold text-rosookh-primary">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                    <div class="min-w-0">
                        <p class="text-sm text-rosookh-text truncate">{{ Auth::user()->name }}</p>
                        <p class="text-xs text-rosookh-textMuted">مدير النظام</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-right px-3 py-2 text-sm text-rosookh-blush rounded-xl hover:bg-rosookh-bgDeep">تسجيل الخروج</button>
                </form>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 bg-rosookh-bg/90 backdrop-blur border-b border-rosookh-border">
                <div class="px-5 py-4 flex items-center justify-between gap-3">
                    <h1 class="font-heading text-lg font-bold text-rosookh-text min-w-0 truncate">{{ $title ?? 'لوحة الإدارة' }}</h1>
                    <div class="flex items-center gap-2 shrink-0">
                        {{-- القائمة الجانبية تختفي على الجوال، فتظهر قائمة الهامبرجر بدلاً منها --}}
                        <details class="relative lg:hidden">
                            <summary class="flex h-11 w-11 cursor-pointer list-none items-center justify-center rounded-xl border border-rosookh-border bg-white text-rosookh-primary" aria-label="فتح قائمة الإدارة">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            </summary>
                            <nav class="absolute left-1/2 z-50 mt-2 w-52 -translate-x-1/2 rounded-2xl border border-rosookh-border bg-rosookh-surface p-1.5 shadow-elevation-2" aria-label="تنقل لوحة الإدارة">
                                @foreach ($adminLinks as [$route, $label, $path])
                                    @php $activeMobile = request()->routeIs($route) || request()->routeIs(str_replace('.index', '.*', $route)); @endphp
                                    <a href="{{ route($route) }}"
                                       class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm transition-colors {{ $activeMobile ? 'bg-rosookh-surface2 font-semibold text-rosookh-text' : 'text-rosookh-sage hover:bg-rosookh-bgDeep hover:text-rosookh-text' }}">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                                        <span>{{ $label }}</span>
                                    </a>
                                @endforeach
                                <form method="POST" action="{{ route('logout') }}" class="border-t border-rosookh-border mt-1 pt-1">
                                    @csrf
                                    <button type="submit" class="w-full rounded-lg px-3 py-2 text-right text-sm text-rosookh-blush hover:bg-rosookh-bgDeep">تسجيل الخروج</button>
                                </form>
                            </nav>
                        </details>

                        <a href="{{ route('home') }}" class="btn btn-ghost btn-sm">الموقع</a>
                        <span class="chip lg:hidden max-w-[9rem] overflow-hidden">{{ Auth::user()->name }}</span>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-5 sm:p-6" role="main">
                @if (session('success'))
                    <div class="mb-6 p-4 rounded-xl border border-rosookh-leaf/30 bg-rosookh-leaf/10 text-rosookh-leaf" role="alert">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-6 p-4 rounded-xl border border-rosookh-blush/30 bg-rosookh-blush/10 text-rosookh-blush" role="alert">{{ session('error') }}</div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
