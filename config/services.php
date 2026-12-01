<?php

return [
    /*
     * محرك التسميع الدقيق (Tilawa) — يعمل على جهاز المستخدم.
     * assetBase: مصدر ملفات الموديل والمرجع. اتركه على الافتراضي أو وجّهه لنسخة مستضافة عندنا.
     */
    'tilawa' => [
        'asset_base' => env('TILAWA_ASSET_BASE', 'https://tilawa.dev/v2/'),
        'tier' => env('TILAWA_TIER', 'auto'),
    ],
];
