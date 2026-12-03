<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'رُسوخ') }} — عالم الأطفال</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://verses.quran.com" crossorigin>
    <link rel="dns-prefetch" href="https://verses.quran.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Alexandria:wght@500;600;700&family=Amiri+Quran&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen antialiased pb-20 md:pb-0">
    <header class="site-header">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-4">
                <a href="{{ route('child.dashboard') }}" class="brand">
                    <img src="{{ asset('images/mascot.jpg') }}" alt="برعم رُسوخ" class="w-9 h-9 rounded-full object-cover ring-1 ring-rosookh-primary/40">
                    <span class="leading-tight">
                        <span class="brand-name block">رُسوخ</span>
                        <span class="brand-sub block">عالم الصغار</span>
                    </span>
                </a>

                <div class="flex items-center gap-2 sm:gap-3">
                    @if (session('family.owner_id'))
                        <a href="{{ route('child.family.back') }}" class="chip whitespace-nowrap" title="العودة إلى حساب ولي الأمر" aria-label="العودة إلى حساب ولي الأمر">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            <span>رجوع إلى حسابي</span>
                        </a>
                    @endif
                    {{-- الأغلفة حول الشرائح ضرورية: تنسيق .chip يفرض display فيتغلّب على hidden --}}
                    <span class="hidden sm:inline-flex">
                        <span class="chip">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 1.5l2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.9-5.2 2.9 1-5.9L1.5 7.7l5.9-.8L10 1.5z"/></svg>
                            {{ $totalStars ?? Auth::user()->childProfile?->total_stars ?? 0 }} نجمة
                        </span>
                    </span>
                    <span class="hidden md:inline-flex"><span class="chip">{{ $levelName ?? Auth::user()->childProfile?->getLevelName() ?? 'بذرة' }}</span></span>
                    <button type="button" data-kid-sounds-toggle class="chip cursor-pointer" aria-pressed="false" aria-label="إيقاف الأصوات" title="إيقاف الأصوات">
                        <svg data-kid-sounds-icon="on" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H3v6h3l5 4V5z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.5 8.5a5 5 0 010 7M18.5 6a9 9 0 010 12"/>
                        </svg>
                        <svg data-kid-sounds-icon="off" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H3v6h3l5 4V5z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 9l5 6M21 9l-5 6"/>
                        </svg>
                    </button>
                    <span class="w-10 h-10 rounded-full overflow-hidden ring-1 ring-rosookh-primary/40">
                        <img src="{{ asset('images/mascot.jpg') }}" alt="" class="w-full h-full object-cover">
                    </span>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6" role="main">
        {{ $slot }}
    </main>

    <nav class="fixed bottom-0 left-0 right-0 bg-rosookh-bg/95 backdrop-blur border-t border-rosookh-border md:hidden z-50" role="navigation" aria-label="التنقل السفلي">
        <div class="grid grid-cols-3 gap-1 px-2 py-2">
            <a href="{{ route('child.dashboard') }}" class="flex flex-col items-center gap-1 p-2 rounded-xl text-rosookh-primary">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V21H3V10.5z"/></svg>
                <span class="text-xs font-semibold">الرئيسية</span>
            </a>
            <a href="{{ route('child.rewards.index') }}" class="flex flex-col items-center gap-1 p-2 rounded-xl text-rosookh-sage">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 4h8v6a4 4 0 11-8 0V4zM8 6H5v2a3 3 0 003 3h0M16 6h3v2a3 3 0 01-3 3h0M12 14v6m-3 0h6"/></svg>
                <span class="text-xs font-semibold">مكافآتي</span>
            </a>
            <a href="{{ route('child.progress.index') }}" class="flex flex-col items-center gap-1 p-2 rounded-xl text-rosookh-sage">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 19v-6m5 6V5m5 14v-9"/></svg>
                <span class="text-xs font-semibold">تقدّمي</span>
            </a>
        </div>
    </nav>

    <x-feedback-widget :child="true" />

    <x-kid-sounds />

    @stack('scripts')
</body>
</html>
