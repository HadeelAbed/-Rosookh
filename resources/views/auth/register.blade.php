<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>إنشاء حساب — {{ config('app.name', 'رُسوخ') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Alexandria:wght@500;600;700&family=Amiri+Quran&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen antialiased">
    <div class="min-h-screen grid lg:grid-cols-[1fr_1.1fr]">
        {{-- Visual side --}}
        <div class="relative hidden lg:flex flex-col items-center justify-center gap-6 p-10 bg-rosookh-bgDeep border-l border-rosookh-border overflow-hidden">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <div class="absolute -top-24 right-0 w-96 h-96 rounded-full bg-rosookh-primary/10 blur-3xl"></div>
                <div class="absolute bottom-0 left-10 w-80 h-80 rounded-full bg-rosookh-leaf/10 blur-3xl"></div>
            </div>
            <div class="arch w-[20rem] aspect-[4/5] flex flex-col items-center justify-end pb-8 relative">
                <img src="{{ asset('images/mascot.jpg') }}" alt="برعم رُسوخ" class="w-52 h-52 rounded-full object-cover"
                     style="-webkit-mask-image: radial-gradient(circle, #000 60%, transparent 78%); mask-image: radial-gradient(circle, #000 60%, transparent 78%);">
            </div>
            <div class="relative text-center max-w-xs">
                <p class="font-heading text-xl text-rosookh-text">خطوة صغيرة اليوم</p>
                <p class="text-sm text-rosookh-textMuted mt-2 leading-relaxed">ورد قصير، وتلاوة، وتسميع — ثم تكبر الطمأنينة مع كل آية.</p>
            </div>
        </div>

        {{-- Form side --}}
        <div class="flex items-start justify-center px-4 sm:px-8 py-10">
            <div class="w-full max-w-md">
                <a href="{{ route('home') }}" class="brand justify-center mb-6">
                    <span class="brand-mark">
                        <x-brand-mark />
                    </span>
                    <span class="leading-tight">
                        <span class="brand-name block">رُسوخ</span>
                        <span class="brand-sub block">رحلتك في حفظ القرآن</span>
                    </span>
                </a>

                <div class="card p-7 sm:p-8">
                    <h1 class="font-heading text-2xl font-bold text-rosookh-text">إنشاء حساب جديد</h1>
                    <p class="lede text-sm mt-1 mb-6">ابدأ بخطوة هادئة، ولا تحتاج أكثر من خمس دقائق.</p>

                    @if ($errors->any())
                        <div class="mb-5 p-4 rounded-xl border border-rosookh-blush/30 bg-rosookh-blush/10 text-sm text-rosookh-blush" role="alert">
                            <ul class="space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register') }}" class="space-y-5">
                        @csrf

                        <div>
                            <label class="label">نوع الحساب</label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="cursor-pointer">
                                    <input type="radio" name="type" value="adult" class="sr-only peer" {{ old('type') === 'adult' ? 'checked' : '' }} required>
                                    <div class="p-4 rounded-xl border text-center transition-all border-rosookh-border bg-rosookh-bgDeep/40 peer-checked:border-rosookh-primary peer-checked:bg-rosookh-primary/10 hover:border-rosookh-primary/40">
                                        <svg class="w-7 h-7 mx-auto mb-2 text-rosookh-primary" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        <p class="font-semibold text-rosookh-text text-sm">للكبار</p>
                                        <p class="text-[0.7rem] text-rosookh-textMuted mt-1">خطة حفظ ومتابعة</p>
                                    </div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="type" value="parent" class="sr-only peer" {{ old('type') === 'parent' ? 'checked' : '' }}>
                                    <div class="p-4 rounded-xl border text-center transition-all border-rosookh-border bg-rosookh-bgDeep/40 peer-checked:border-rosookh-primary peer-checked:bg-rosookh-primary/10 hover:border-rosookh-primary/40">
                                        <svg class="w-7 h-7 mx-auto mb-2 text-rosookh-primary" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                        <p class="font-semibold text-rosookh-text text-sm">ولي أمر</p>
                                        <p class="text-[0.7rem] text-rosookh-textMuted mt-1">متابعة الأبناء</p>
                                    </div>
                                </label>
                            </div>
                            @error('type')
                                <p class="error-text mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="input-group">
                            <label for="name" class="label">الاسم الكامل</label>
                            <input type="text" id="name" name="name" class="input" value="{{ old('name') }}" required autocomplete="name" placeholder="أحمد محمد">
                            @error('name')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div class="input-group">
                            <label for="email" class="label">البريد الإلكتروني</label>
                            <input type="email" id="email" name="email" class="input" value="{{ old('email') }}" required autocomplete="email" placeholder="name@example.com">
                            @error('email')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div class="input-group">
                                <label for="password" class="label">كلمة المرور</label>
                                <input type="password" id="password" name="password" class="input" required autocomplete="new-password" placeholder="••••••••">
                                @error('password')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div class="input-group">
                                <label for="password_confirmation" class="label">تأكيد كلمة المرور</label>
                                <input type="password" id="password_confirmation" name="password_confirmation" class="input" required autocomplete="new-password" placeholder="••••••••">
                                @error('password_confirmation')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div id="child-fields" class="space-y-4 border-t border-rosookh-border pt-5" style="display: none;">
                            <div>
                                <h3 class="font-heading text-base text-rosookh-text">معلومات الطفل <span class="text-xs font-normal text-rosookh-textMuted">(اختياري)</span></h3>
                                <p class="text-xs text-rosookh-textMuted mt-1">يمكنك تركها فارغة الآن، وإضافة طفلك متى شئت من لوحة ولي الأمر بعد الدخول.</p>
                            </div>

                            <div class="input-group">
                                <label for="child_nickname" class="label">اسم الطفل المستعار</label>
                                <input type="text" id="child_nickname" name="child_nickname" class="input" value="{{ old('child_nickname') }}" placeholder="بطلنا الصغير" maxlength="50">
                                @error('child_nickname')<p class="error-text">{{ $message }}</p>@enderror
                                <p class="helper-text">اسم للعرض فقط، دون بيانات حقيقية</p>
                            </div>

                            <div class="input-group">
                                <label for="child_birth_year" class="label">سنة الميلاد</label>
                                <input type="number" id="child_birth_year" name="child_birth_year" class="input" value="{{ old('child_birth_year') }}" min="{{ now()->year - 15 }}" max="{{ now()->year - 4 }}" placeholder="2015">
                                @error('child_birth_year')<p class="error-text">{{ $message }}</p>@enderror
                                <p class="helper-text">لحساب مناسب للعمر (٧–١٥ سنة)</p>
                            </div>

                            <div class="input-group">
                                <label class="label">الصورة الرمزية</label>
                                <div class="flex gap-3 overflow-x-auto pb-2">
                                    @foreach (['avatar_1'=>'👦','avatar_2'=>'👧','avatar_3'=>'🧒','avatar_4'=>'👶','avatar_5'=>'🧑','avatar_6'=>'👨‍🦱'] as $id => $emoji)
                                        <label class="cursor-pointer flex-shrink-0">
                                            <input type="radio" name="child_avatar" value="{{ $id }}" class="sr-only peer" {{ old('child_avatar', 'avatar_1') === $id ? 'checked' : '' }}>
                                            <div class="w-14 h-14 rounded-xl border border-rosookh-border bg-rosookh-bgDeep/40 flex items-center justify-center text-2xl transition-all peer-checked:border-rosookh-primary peer-checked:bg-rosookh-primary/10">
                                                {{ $emoji }}
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="terms" value="1" class="mt-1 w-4 h-4 rounded border-rosookh-border bg-transparent accent-[#C9B27A]" required>
                            <span class="text-sm text-rosookh-textMuted">
                                أوافق على <a href="#" class="text-rosookh-primary hover:underline">شروط الاستخدام</a> و <a href="#" class="text-rosookh-primary hover:underline">سياسة الخصوصية</a>
                            </span>
                        </label>
                        @error('terms')<p class="error-text">{{ $message }}</p>@enderror

                        <button type="submit" class="btn btn-primary btn-lg w-full">إنشاء الحساب</button>
                    </form>

                    <p class="mt-6 text-center text-sm text-rosookh-textMuted">
                        لديك حساب بالفعل؟
                        <a href="{{ route('login') }}" class="text-rosookh-primary font-semibold hover:underline">سجّل الدخول</a>
                    </p>
                </div>

                <div class="mt-6 text-center">
                    <div class="flex flex-wrap justify-center gap-2 text-xs">
                        <span class="chip">نص قرآني معتمد</span>
                        <span class="chip">تلاوات متعددة</span>
                        <span class="chip">تتبع التقدم</span>
                        <span class="chip">مراجعة ذكية</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const typeRadios = document.querySelectorAll('input[name="type"]');
            const childFields = document.getElementById('child-fields');

            // Child details are always optional: a parent may add children after signing in.
            typeRadios.forEach(radio => {
                radio.addEventListener('change', () => {
                    childFields.style.display = (radio.checked && radio.value === 'parent') ? 'block' : 'none';
                });
            });

            const checkedRadio = document.querySelector('input[name="type"]:checked');
            if (checkedRadio && checkedRadio.value === 'parent') {
                childFields.style.display = 'block';
            }
        });
    </script>
</body>
</html>
