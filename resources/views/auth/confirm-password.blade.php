<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأكيد كلمة المرور - {{ config('app.name', 'رُسوخ') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Alexandria:wght@500;600;700&family=Amiri+Quran&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-rosookh-bg min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full">
        <div class="card p-8">
            <h2 class="text-2xl font-heading text-rosookh-text text-center mb-3">تأكيد كلمة المرور</h2>
            <p class="text-sm text-rosookh-textMuted text-center mb-6">هذه منطقة محمية، أكد كلمة المرور للمتابعة.</p>

            @if ($errors->any())
                <div class="mb-6 p-4 bg-rosookh-blush/10 border border-rosookh-blush/35 text-rosookh-blush rounded-lg" role="alert">
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
                @csrf
                <div class="input-group">
                    <label for="password" class="label">كلمة المرور</label>
                    <input type="password" id="password" name="password" class="input" required autofocus autocomplete="current-password" placeholder="••••••••">
                </div>

                <button type="submit" class="btn-primary w-full">تأكيد</button>
            </form>
        </div>
    </div>
</body>
</html>
