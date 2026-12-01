<?php

$tilawaBase = public_path('tilawa/v2');
$hasLite = is_file($tilawaBase.'/models/tilawa-v2-lite-c16-l128-int8/1/model.onnx');
$hasFull = is_file($tilawaBase.'/models/tilawa-v2-full-c16-l128-int8/1/model.onnx');

return [
    /*
     * محرك التسميع الدقيق (Tilawa) — يعمل على جهاز المستخدم.
     * إذا نزّلت الملفات محلياً بـ`php artisan tilawa:assets` تُخدم من نفس الموقع،
     * وإلا يرجع للتحميل من tilawa.dev.
     */
    'tilawa' => [
        'asset_base' => env('TILAWA_ASSET_BASE', $hasLite ? '/tilawa/v2/' : 'https://tilawa.dev/v2/'),
        'tier' => env('TILAWA_TIER', $hasFull ? 'auto' : ($hasLite ? 'lite' : 'auto')),
    ],
];
