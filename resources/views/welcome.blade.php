<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'رُسوخ') }} — مع كل آية، طمأنينة تكبر</title>
    <meta name="description" content="رُسوخ منصة لحفظ القرآن الكريم بخطوات هادئة، وخطط تناسب يومك، ومتابعة لمن تحب.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Alexandria:wght@500;600;700&family=Amiri+Quran&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="antialiased theme-pastel">
    {{-- ===== Header ===== --}}
    <header class="site-header">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-[4.5rem] gap-4">
                <a href="{{ route('home') }}" class="brand">
                    <span class="brand-mark">
                        <x-brand-mark />
                    </span>
                    <span class="leading-tight">
                        <span class="brand-name block">رُسوخ</span>
                        <span class="brand-sub block">رحلتك في حفظ القرآن</span>
                    </span>
                </a>

                <nav class="hidden md:flex items-center gap-7">
                    <a href="#steps" class="nav-link">كيف تبدأ</a>
                    <a href="#features" class="nav-link">لماذا رُسوخ</a>
                    <a href="#kids" class="nav-link">للصغار</a>
                </nav>

                <div class="flex items-center gap-2 sm:gap-3">
                    @auth
                        <a href="{{ auth()->user()->getDashboardRoute() }}" class="btn btn-secondary btn-sm sm:btn">لوحتي</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-ghost btn-sm sm:btn">دخول</a>
                        <a href="{{ route('register') }}" class="btn btn-primary btn-sm sm:btn">ابدأ رحلتك</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    {{-- ===== Hero ===== --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="absolute -top-24 -right-24 w-[26rem] h-[26rem] rounded-full bg-rosookh-primary/8 blur-3xl"></div>
            <div class="absolute bottom-0 left-0 w-[24rem] h-[24rem] rounded-full bg-rosookh-leaf/10 blur-3xl"></div>
            <svg class="absolute top-16 left-1/4 w-1.5 h-1.5 text-rosookh-primary/40 star-twinkle" viewBox="0 0 8 8" fill="currentColor"><circle cx="4" cy="4" r="3"/></svg>
            <svg class="absolute top-40 left-10 w-2 h-2 text-rosookh-primary/30 star-twinkle" style="animation-delay:1.6s" viewBox="0 0 8 8" fill="currentColor"><circle cx="4" cy="4" r="3"/></svg>
        </div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-20">
            <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
                <div class="text-center lg:text-right order-2 lg:order-1">
                    <span class="eyebrow">منصة قرآنية هادئة</span>
                    <h1 class="page-title mt-4">
                        مع كل آية،<br>
                        <span class="accent-teal">طمأنينة تكبر.</span>
                    </h1>
                    <p class="lede mt-5 max-w-xl mx-auto lg:mx-0">
                        رُسوخ يرافقك في حفظ القرآن بخطوات صغيرة ثابتة: خطة تناسب يومك،
                        تلاوة تسمعها، وتسميع تطمئن به — دون ضغط ولا استعجال.
                    </p>

                    <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center lg:justify-start">
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                            ابدأ رحلتك مجاناً
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7-7l-7 7 7 7"/></svg>
                        </a>
                        <a href="#features" class="btn btn-secondary btn-lg">تعرّف على المنصة</a>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center justify-center lg:justify-start gap-x-6 gap-y-2.5 text-[0.8125rem] text-rosookh-textMuted">
                        @foreach (['نص قرآني معتمد', 'تلاوات مرخّصة', 'خصوصية الأطفال محمية'] as $item)
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-4 h-4 text-rosookh-leaf" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                {{ $item }}
                            </span>
                        @endforeach
                    </div>
                </div>

                {{-- الماسكوت وبطاقة الورد --}}
                <div class="relative order-1 lg:order-2">
                    <div class="relative mx-auto w-full max-w-[24rem]">
                        <div class="arch pastel-arch flex flex-col items-center justify-between gap-3 pt-8 pb-5 px-4 sm:px-5">
                            <span class="text-[0.68rem] tracking-[0.28em] text-rosookh-sage">رُسوخ</span>

                            <img src="{{ asset('images/mascot.jpg') }}"
                                 alt="برعم رُسوخ"
                                 class="w-32 h-32 sm:w-40 sm:h-40 rounded-full object-cover ring-2 ring-white/70 shadow-[0_24px_50px_-24px_rgba(23,69,60,0.55)]"
                                 style="-webkit-mask-image: radial-gradient(circle, #000 60%, transparent 76%); mask-image: radial-gradient(circle, #000 60%, transparent 76%);">

                            <div class="pastel-lesson">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[0.68rem] font-semibold tracking-wide text-rosookh-sage">وردك اليوم</span>
                                    <span class="text-xs font-bold text-rosookh-primary">٤٢٪</span>
                                </div>

                                <div class="mt-1.5 flex items-end justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-heading text-base leading-snug text-rosookh-text truncate">سورة الملك</p>
                                        <p class="mt-0.5 text-xs text-rosookh-textMuted">الآيات ١–٥</p>
                                    </div>
                                    <a href="{{ route('login') }}" class="pastel-continue">
                                        متابعة
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                    </a>
                                </div>

                                <div class="progress mt-3"><div class="progress-bar" style="width:42%"></div></div>
                            </div>
                        </div>

                        <div class="absolute -right-3 top-16 hidden sm:flex items-center gap-2 chip">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M9 4a1 1 0 112 0v1.1a5 5 0 013.9 3.9H16a1 1 0 110 2h-1.1A5 5 0 0111 15v1a1 1 0 11-2 0v-1a5 5 0 01-3.9-3.9H4a1 1 0 110-2h1.1A5 5 0 019 5.1V4z"/></svg>
                            ١٢ يوماً متتالية
                        </div>
                        <div class="absolute -left-3 bottom-24 hidden sm:flex items-center gap-2 chip">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 1.5l2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.9-5.2 2.9 1-5.9L1.5 7.7l5.9-.8L10 1.5z"/></svg>
                            ٢٥٠ نقطة
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== شريط آية ===== --}}
    <section class="pastel-verse">
        <div class="max-w-3xl mx-auto px-5 text-center">
            <p class="pastel-verse-text">إِنَّا نَحْنُ نَزَّلْنَا الذِّكْرَ وَإِنَّا لَهُ لَحَافِظُونَ</p>
            <p class="pastel-verse-ref">
                <span class="pastel-verse-line" aria-hidden="true"></span>
                سورة الحجر · الآية ٩
                <span class="pastel-verse-line" aria-hidden="true"></span>
            </p>
        </div>
    </section>

    {{-- ===== الخطوات ===== --}}
    <section id="steps" class="py-16 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="eyebrow">البداية</span>
                <h2 class="section-title mt-2.5">كيف تبدأ رحلتك</h2>
                <p class="lede mt-3">ثلاث خطوات قصيرة، ثم استمرار هادئ يوماً بعد يوم.</p>
            </div>

            <div class="relative mt-9 grid md:grid-cols-3 gap-5">
                <div class="hidden md:block absolute top-[3.6rem] right-[14%] left-[14%] border-t-2 border-dashed border-rosookh-sage/20" aria-hidden="true"></div>

                @foreach ([
                    ['٠١', 'اختر خطتك', 'حدّد سورة أو جزءاً، ووقتاً يناسب يومك — خمس دقائق تكفي للبداية.', 'plan'],
                    ['٠٢', 'استمع ثم احفظ', 'تلاوة واضحة، وتكرار قصير، ثم خطوة صغيرة تحفظها بثبات.', 'listen'],
                    ['٠٣', 'سمّع وراجع', 'تسميع ذاتي ومراجعة على تكرار متباعد، حتى يرسخ ما حفظته.', 'recite'],
                ] as [$num, $title, $desc, $icon])
                    <div class="card card-hover pastel-card-cream pastel-step p-6">
                        <div class="flex items-center justify-between gap-3">
                            <span class="pastel-step-num">{{ $num }}</span>
                            <span class="pastel-step-icon">
                                @switch($icon)
                                    @case('plan')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                        @break
                                    @case('listen')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 14v-2a8 8 0 1116 0v2M4 14a2 2 0 002 2h1v-5H6a2 2 0 00-2 2zm16 0a2 2 0 00-2-2h-1v5h1a2 2 0 002-2z"/></svg>
                                        @break
                                    @default
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a5.5 5.5 0 005.5-5.5V6a5.5 5.5 0 00-11 0v7a5.5 5.5 0 005.5 5.5zM5 12v.5a7 7 0 0014 0V12M12 19.5V22"/></svg>
                                @endswitch
                            </span>
                        </div>

                        <h3 class="font-heading text-lg text-rosookh-text mt-4">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-rosookh-sage">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== المزايا ===== --}}
    <section id="features" class="py-16 sm:py-20 bg-rosookh-bgDeep border-y border-rosookh-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="eyebrow">لماذا رُسوخ</span>
                <h2 class="section-title mt-2.5">كل تفصيل يخدم الحفظ</h2>
                <p class="lede mt-3">لا تعقيد، لا ضغط. فقط ما يساعدك على الثبات: تكرار قصير، ومراجعة متّسقة، ووضوح في تقدمك.</p>
            </div>

            <div class="mt-9 grid sm:grid-cols-2 lg:grid-cols-3 auto-rows-fr gap-5">
                @foreach ([
                    ['plan', 'خطط تناسب يومك', 'خطة يومية أو أسبوعية، لسورة أو جزء أو صفحة، مع تتبع تلقائي لما أنجزته.', true],
                    ['audio', 'تلاوات متعددة', 'اختر القارئ والسرعة، وكرّر الآية كما تحتاج دون أن تفارق مكانك.', true],
                    ['graph', 'تقدم واضح', 'إحصاءات هادئة: ما حفظت، ما يحتاج مراجعة، وما اقترب موعده.', true],
                    ['heart', 'متابعة ولي الأمر', 'لوحة للأهل فيها تقدم الأبناء وجلساتهم، وتشجيع بلا ضغط.', false],
                    ['shield', 'خصوصية محفوظة', 'بيانات الأطفال محمية، وصلاحيات واضحة لكل دور في المنصة.', false],
                    ['book', 'نص معتمد', 'نص قرآني موثّق برواية حفص، مع بيانات الأجزاء والصفحات.', false],
                ] as [$icon, $title, $desc, $lead])
                    <div class="card card-hover pastel-card-lavender pastel-feature p-6 h-full flex flex-col {{ $lead ? 'pastel-feature-lead' : '' }}">
                        <span class="pastel-icon-tile">
                            @switch($icon)
                                @case('plan')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                    @break
                                @case('audio')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18V6l10-2v12M9 18a3 3 0 11-6 0 3 3 0 016 0zm10-2a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    @break
                                @case('graph')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 19v-6m5 6V5m5 14v-9"/></svg>
                                    @break
                                @case('heart')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20s-7-4.35-7-9a4 4 0 017-2.65A4 4 0 0119 11c0 4.65-7 9-7 9z"/></svg>
                                    @break
                                @case('shield')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"/></svg>
                                    @break
                                @default
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 4h9a3 3 0 013 3v13H9a3 3 0 01-3-3V4zM6 17a3 3 0 013-3h9"/></svg>
                            @endswitch
                        </span>

                        <h3 class="font-heading text-base text-rosookh-text mt-4">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-rosookh-sage">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== للأطفال ===== --}}
    <section id="kids" class="py-16 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="card pastel-card-cream p-7 sm:p-10 grid md:grid-cols-[auto_1fr_auto] gap-7 md:gap-9 items-center">
                <img src="{{ asset('images/mascot.jpg') }}" alt="برعم رُسوخ"
                     class="w-28 h-28 sm:w-36 sm:h-36 rounded-full object-cover mx-auto ring-2 ring-white/70 shadow-[0_20px_40px_-22px_rgba(23,69,60,0.45)]"
                     style="-webkit-mask-image: radial-gradient(circle, #000 62%, transparent 78%); mask-image: radial-gradient(circle, #000 62%, transparent 78%);">
                <div class="text-center md:text-right">
                    <span class="eyebrow">وضع الصغار</span>
                    <h2 class="section-title mt-2">رفيق صغير يرافقهم بخطوة</h2>
                    <p class="lede mt-3">استمع، اقرأ، سمّع — ثلاث مهام قصيرة ينتظر بعدها نجوم وملصقات. لا عقوبات، ولا ضغط، فقط تشجيع.</p>
                </div>
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg justify-self-center">ابدأ مع طفلك</a>
            </div>
        </div>
    </section>

    {{-- ===== أرقام ===== --}}
    <section class="border-y border-rosookh-border bg-rosookh-bgDeep/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-2 md:grid-cols-4 gap-x-6 gap-y-9 text-center">
            @foreach ([['١١٤', 'سورة كاملة'], ['٣', 'أوضاع: كبار، صغار، أهل'], ['٥ دقائق', 'تكفي للبداية'], ['١', 'ورد في اليوم']] as [$value, $label])
                <div class="pastel-stat">
                    <p class="pastel-stat-value">{{ $value }}</p>
                    <p class="pastel-stat-label">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ===== CTA ===== --}}
    <section class="py-16 sm:py-20">
        <div class="max-w-3xl mx-auto px-4 text-center">
            <h2 class="page-title">آيةٌ واحدة اليوم، تكفي.</h2>
            <p class="lede mt-4">ابدأ بورد صغير، واتركه يكبر معك. رُسوخ مجاني للبدء.</p>
            <a href="{{ route('register') }}" class="btn btn-primary btn-xl mt-8">أنشئ حسابك الآن</a>
            <p class="mt-4 text-[0.8125rem] text-rosookh-textMuted">لا يتطلب بطاقة ائتمان</p>
        </div>
    </section>

    {{-- ===== Footer ===== --}}
    <footer class="border-t border-rosookh-border pt-12 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid sm:grid-cols-2 md:grid-cols-4 gap-x-10 gap-y-9 mb-10">
                <div class="sm:col-span-2 md:col-span-1">
                    <div class="brand mb-3">
                        <span class="brand-mark">
                            <x-brand-mark />
                        </span>
                        <span class="brand-name">رُسوخ</span>
                    </div>
                    <p class="max-w-xs text-sm leading-relaxed text-rosookh-textMuted">منصة قرآنية تساعدك على حفظ كتاب الله ومراجعته، بتنظيم هادئ وتتبع واضح.</p>
                </div>
                <div>
                    <h4 class="footer-title">روابط</h4>
                    <ul class="footer-links">
                        <li><a href="{{ route('home') }}">الرئيسية</a></li>
                        <li><a href="{{ route('register') }}">التسجيل</a></li>
                        <li><a href="{{ route('login') }}">تسجيل الدخول</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="footer-title">سياسات</h4>
                    <ul class="footer-links">
                        <li><a href="{{ route('legal.privacy') }}">سياسة الخصوصية</a></li>
                        <li><a href="{{ route('legal.terms') }}">شروط الاستخدام</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="footer-title">تواصل</h4>
                    <ul class="footer-links">
                        <li><a href="mailto:hadeeliug@gmail.com" class="footer-email">hadeeliug@gmail.com</a></li>
                        <li>غزة، فلسطين</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-rosookh-border pt-6 flex flex-col md:flex-row items-center justify-between gap-2.5 text-[0.8125rem] text-rosookh-textMuted">
                <p>&copy; {{ date('Y') }} رُسوخ. جميع الحقوق محفوظة.</p>
                <p>صُنع بعناية لحفظ كتاب الله</p>
            </div>
        </div>
    </footer>
</body>
</html>
