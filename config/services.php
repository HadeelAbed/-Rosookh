<?php

return [
    // تفريغ صوتي بديل للتسميع (حصة مجانية) — المفتاح في .env فقط
    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_STT_MODEL', 'whisper-large-v3-turbo'),
        // سقف يومي لكل حساب (٠ = بلا سقف)
        'daily_limit' => env('GROQ_STT_DAILY_LIMIT', 150),
    ],
];
