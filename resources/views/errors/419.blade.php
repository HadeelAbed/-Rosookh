<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>انتهت صلاحية الصفحة — رُسوخ</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 1.5rem;
            background: #f6f4ee;
            color: #1f2a24;
            font-family: system-ui, -apple-system, "Segoe UI", Tahoma, "Noto Naskh Arabic", sans-serif;
            line-height: 1.8;
        }
        .card {
            width: 100%;
            max-width: 34rem;
            background: #fff;
            border: 1px solid #e5e0d3;
            border-radius: 1rem;
            padding: 2rem 1.75rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(31, 42, 36, .06);
        }
        .badge {
            display: inline-block;
            margin-bottom: .75rem;
            padding: .25rem .75rem;
            border-radius: 999px;
            background: #fdf3e7;
            color: #96652a;
            font-size: .8rem;
            font-weight: 600;
        }
        h1 { margin: 0 0 .5rem; font-size: 1.35rem; }
        p { margin: 0 0 1.25rem; color: #55605a; font-size: .95rem; }
        .actions { display: flex; gap: .6rem; justify-content: center; flex-wrap: wrap; }
        a {
            display: inline-block;
            padding: .65rem 1.25rem;
            border-radius: .7rem;
            text-decoration: none;
            font-weight: 600;
            font-size: .95rem;
        }
        .primary { background: #1f6f4a; color: #fff; }
        .secondary { background: #eef2ee; color: #1f2a24; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">419</span>
        <h1>انتهت صلاحية هذه الصفحة</h1>
        <p>
            لحماية حسابك، تنتهي صلاحية النموذج بعد فترة من تركه مفتوحاً دون إرسال.
            لم يُفقد شيء من بياناتك — أعد تحميل الصفحة ثم أرسل النموذج من جديد.
        </p>
        <div class="actions">
            <a class="primary" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}">رجوع وإعادة المحاولة</a>
            <a class="secondary" href="{{ url('/') }}">الصفحة الرئيسية</a>
        </div>
    </div>
</body>
</html>
