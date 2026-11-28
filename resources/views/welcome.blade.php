<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'رُسوخ') }} — مع كل آية، طمأنينة تكبر</title>
    <meta name="description" content="رُسوخ منصة لحفظ القرآن الكريم بخطوات هادئة، وخطط تناسب يومك، ومتابعة لمن تحب.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&family=Almarai:wght@300;400;700;800&family=Amiri+Quran&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="antialiased">
    {{-- ===== Header ===== --}}
    <header class="site-header">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20 gap-4">
                <a href="{{ route('home') }}" class="brand">
                    <span class="brand-mark">
                        <x-brand-mark />
                    </span>
                    <span class="leading-tight">
                        <span class="brand-name block">رُسوخ</span>
                        <span class="brand-sub block">رحلتك في حفظ القرآن</span>
                    </span>
                </a>

                <nav class="hidden md:flex items-center gap-8">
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
            <div class="absolute -top-24 -right-24 w-[28rem] h-[28rem] rounded-full bg-rosookh-primary/10 blur-3xl"></div>
            <div class="absolute bottom-0 left-0 w-[26rem] h-[26rem] rounded-full bg-rosookh-leaf/10 blur-3xl"></div>
            <svg class="absolute top-16 left-1/4 w-1.5 h-1.5 text-rosookh-primary star-twinkle" viewBox="0 0 8 8" fill="currentColor"><circle cx="4" cy="4" r="3"/></svg>
            <svg class="absolute top-40 left-10 w-2 h-2 text-rosookh-primary/60 star-twinkle" style="animation-delay:1.6s" viewBox="0 0 8 8" fill="currentColor"><circle cx="4" cy="4" r="3"/></svg>
            <svg class="absolute bottom-24 right-1/3 w-1.5 h-1.5 text-rosookh-creamSoft/50 star-twinkle" style="animation-delay:3s" viewBox="0 0 8 8" fill="currentColor"><circle cx="4" cy="4" r="3"/></svg>
        </div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">
            <div class="grid lg:grid-cols-2 gap-14 lg:gap-20 items-center">
                <div class="text-center lg:text-right order-2 lg:order-1">
                    <span class="eyebrow">منصة قرآنية هادئة</span>
                    <h1 class="page-title mt-4 text-4xl sm:text-5xl lg:text-[3.4rem] leading-[1.3]">
                        مع كل آية،<br>
                        <span class="text-rosookh-primary">طمأنينة تكبر.</span>
                    </h1>
                    <p class="lede mt-6 max-w-xl mx-auto lg:mx-0 text-lg">
                        رُسوخ يرافقك في حفظ القرآن بخطوات صغيرة ثابتة: خطة تناسب يومك،
                        تلاوة تسمعها، وتسميع تطمئن به — دون ضغط ولا استعجال.
                    </p>

                    <div class="mt-9 flex flex-col sm:flex-row gap-3 justify-center lg:justify-start">
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                            ابدأ رحلتك مجاناً
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7-7l-7 7 7 7"/></svg>
                        </a>
                        <a href="#features" class="btn btn-outline btn-lg">تعرّف على المنصة</a>
                    </div>

                    <div class="mt-10 flex flex-wrap items-center justify-center lg:justify-start gap-x-6 gap-y-3 text-sm text-rosookh-textMuted">
                        @foreach (['نص قرآني معتمد', 'تلاوات مرخّصة', 'خصوصية الأطفال محمية'] as $item)
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-4 h-4 text-rosookh-leaf" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                {{ $item }}
                            </span>
                        @endforeach
                    </div>
                </div>

                {{-- القوس والمهمة --}}
                <div class="relative order-1 lg:order-2">
                    <div class="relative mx-auto w-full max-w-[26rem]">
                        <div class="arch aspect-[3/4] flex flex-col items-center justify-between pt-10 pb-8 px-6">
                            <div class="text-center">
                                <span class="text-[0.7rem] tracking-[0.25em] text-rosookh-primary/80">رُسوخ</span>
                            </div>

                            <img src="{{ asset('images/mascot.jpg') }}"
                                 alt="برعم رُسوخ"
                                 class="w-40 h-40 sm:w-48 sm:h-48 rounded-full object-cover ring-1 ring-rosookh-primary/25 shadow-[0_25px_60px_-25px_rgba(0,0,0,0.9)]"
                                 style="-webkit-mask-image: radial-gradient(circle, #000 58%, transparent 76%); mask-image: radial-gradient(circle, #000 58%, transparent 76%);">

                            <div class="w-full card p-4 bg-rosookh-bgDeep/70 backdrop-blur">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs text-rosookh-textMuted">أكمل وردك اليومي</span>
                                    <span class="text-xs font-bold text-rosookh-primary">٤٢٪</span>
                                </div>
                                <p class="font-heading text-rosookh-text mb-3">سورة الملك · الآيات ١–٥</p>
                                <div class="progress"><div class="progress-bar" style="width:42%"></div></div>
                            </div>
                        </div>

                        <div class="absolute -right-3 top-16 hidden sm:flex items-center gap-2 chip bg-rosookh-bgDeep/90">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M9 4a1 1 0 112 0v1.1a5 5 0 013.9 3.9H16a1 1 0 110 2h-1.1A5 5 0 0111 15v1a1 1 0 11-2 0v-1a5 5 0 01-3.9-3.9H4a1 1 0 110-2h1.1A5 5 0 019 5.1V4z"/></svg>
                            ١٢ يوماً متتالية
                        </div>
                        <div class="absolute -left-3 bottom-24 hidden sm:flex items-center gap-2 chip bg-rosookh-bgDeep/90">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 1.5l2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.9-5.2 2.9 1-5.9L1.5 7.7l5.9-.8L10 1.5z"/></svg>
                            ٢٥٠ نقطة
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== شريط آية ===== --}}
    <section class="ayah-strip py-10">
        <div class="max-w-4xl mx-auto px-4 text-center">
            <p class="quran-text text-xl sm:text-2xl text-rosookh-creamSoft">إِنَّا نَحْنُ نَزَّلْنَا الذِّكْرَ وَإِنَّا لَهُ لَحَافِظُونَ</p>
            <p class="mt-3 text-xs tracking-[0.2em] text-rosookh-primary">سورة الحجر — ٩</p>
        </div>
    </section>

    {{-- ===== الخطوات ===== --}}
    <section id="steps" class="py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="eyebrow">البداية</span>
                <h2 class="section-title mt-3">كيف تبدأ رحلتك</h2>
                <p class="lede mt-3">ثلاث خطوات قصيرة، ثم استمرار هادئ يوماً بعد يوم.</p>
            </div>

            <div class="mt-10 grid md:grid-cols-3 gap-5">
                @foreach ([
                    ['٠١', 'اختر خطتك', 'حدّد سورة أو جزءاً، ووقتاً يناسب يومك — خمس دقائق تكفي للبداية.'],
                    ['٠٢', 'استمع ثم احفظ', 'تلاوة واضحة، وتكرار قصير، ثم خطوة صغيرة تحفظها بثبات.'],
                    ['٠٣', 'سمّع وراجع', 'تسميع ذاتي ومراجعة على تكرار متباعد، حتى يرسخ ما حفظته.'],
                ] as [$num, $title, $desc])
                    <div class="card card-hover p-6">
                        <span class="font-heading text-3xl text-rosookh-primary/50">{{ $num }}</span>
                        <h3 class="font-heading text-xl text-rosookh-text mt-3">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-rosookh-sage">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== المزايا ===== --}}
    <section id="features" class="py-20 bg-rosookh-bgDeep border-y border-rosookh-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="eyebrow">لماذا رُسوخ</span>
                <h2 class="section-title mt-3">كل تفصيل يخدم الحفظ</h2>
                <p class="lede mt-3">لا تعقيد، لا ضغط. فقط ما يساعدك على الثبات: تكرار قصير، ومراجعة متّسقة، ووضوح في تقدمك.</p>
            </div>

            <div class="mt-10 grid md:grid-cols-3 gap-5">
                @foreach ([
                    ['plan', 'خطط تناسب يومك', 'خطة يومية أو أسبوعية، لسورة أو جزء أو صفحة، مع تتبع تلقائي لما أنجزته.'],
                    ['audio', 'تلاوات متعددة', 'اختر القارئ والسرعة، وكرّر الآية كما تحتاج دون أن تفارق مكانك.'],
                    ['graph', 'تقدم واضح', 'إحصاءات هادئة: ما حفظت، ما يحتاج مراجعة، وما اقترب موعده.'],
                    ['heart', 'متابعة ولي الأمر', 'لوحة للأهل فيها تقدم الأبناء وجلساتهم، وتشجيع بلا ضغط.'],
                    ['shield', 'خصوصية محفوظة', 'بيانات الأطفال محمية، وصلاحيات واضحة لكل دور في المنصة.'],
                    ['book', 'نص معتمد', 'نص قرآني موثّق برواية حفص، مع بيانات الأجزاء والصفحات.'],
                ] as [$icon, $title, $desc])
                    <div class="card card-hover p-6">
                        <span class="w-11 h-11 rounded-xl bg-rosookh-surface2 border border-rosookh-border flex items-center justify-center text-rosookh-primary">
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
                        <h3 class="font-heading text-lg text-rosookh-text mt-4">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-rosookh-sage">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== للأطفال ===== --}}
    <section id="kids" class="py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="card p-8 sm:p-10 grid md:grid-cols-[auto_1fr_auto] gap-8 items-center">
                <img src="{{ asset('images/mascot.jpg') }}" alt="برعم رُسوخ"
                     class="w-32 h-32 sm:w-40 sm:h-40 rounded-full object-cover mx-auto ring-1 ring-rosookh-primary/25"
                     style="-webkit-mask-image: radial-gradient(circle, #000 60%, transparent 78%); mask-image: radial-gradient(circle, #000 60%, transparent 78%);">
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
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
            @foreach ([['١١٤', 'سورة كاملة'], ['٣', 'أوضاع: كبار، صغار، أهل'], ['٥ دقائق', 'تكفي للبداية'], ['١', 'ورد في اليوم']] as [$value, $label])
                <div>
                    <p class="font-heading text-3xl text-rosookh-primary">{{ $value }}</p>
                    <p class="text-sm text-rosookh-textMuted mt-1">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ===== CTA ===== --}}
    <section class="py-20">
        <div class="max-w-3xl mx-auto px-4 text-center">
            <h2 class="page-title">آيةٌ واحدة اليوم، تكفي.</h2>
            <p class="lede mt-4">ابدأ بورد صغير، واتركه يكبر معك. رُسوخ مجاني للبدء.</p>
            <a href="{{ route('register') }}" class="btn btn-primary btn-xl mt-8">أنشئ حسابك الآن</a>
            <p class="text-xs text-rosookh-textMuted mt-4">لا يتطلب بطاقة ائتمان</p>
        </div>
    </section>

    {{-- ===== Footer ===== --}}
    <footer class="border-t border-rosookh-border pt-14 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-4 gap-10 mb-10">
                <div>
                    <div class="brand mb-4">
                        <span class="brand-mark">
                            <x-brand-mark />
                        </span>
                        <span class="brand-name">رُسوخ</span>
                    </div>
                    <p class="text-sm leading-relaxed text-rosookh-textMuted">منصة قرآنية تساعدك على حفظ كتاب الله ومراجعته، بتنظيم هادئ وتتبع واضح.</p>
                </div>
                <div>
                    <h4 class="font-heading text-rosookh-text mb-3">روابط</h4>
                    <ul class="space-y-2 text-sm text-rosookh-textMuted">
                        <li><a href="{{ route('home') }}" class="hover:text-rosookh-text">الرئيسية</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-rosookh-text">التسجيل</a></li>
                        <li><a href="{{ route('login') }}" class="hover:text-rosookh-text">تسجيل الدخول</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-heading text-rosookh-text mb-3">سياسات</h4>
                    <ul class="space-y-2 text-sm text-rosookh-textMuted">
                        <li><a href="#" class="hover:text-rosookh-text">سياسة الخصوصية</a></li>
                        <li><a href="#" class="hover:text-rosookh-text">شروط الاستخدام</a></li>
                        <li><a href="#" class="hover:text-rosookh-text">حماية الأطفال</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-heading text-rosookh-text mb-3">تواصل</h4>
                    <ul class="space-y-2 text-sm text-rosookh-textMuted">
                        <li>support@rosookh.sa</li>
                        <li>الرياض، المملكة العربية السعودية</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-rosookh-border pt-6 flex flex-col md:flex-row items-center justify-between gap-3 text-sm text-rosookh-textMuted">
                <p>&copy; {{ date('Y') }} رُسوخ. جميع الحقوق محفوظة.</p>
                <p>صُنع بعناية لحفظ كتاب الله</p>
            </div>
        </div>
    </footer>
</body>
</html>
