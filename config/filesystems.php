<?php

return [

    /*
    |--------------------------------------------------------------------------
    | القرص الافتراضي
    |--------------------------------------------------------------------------
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | الأقراص
    |--------------------------------------------------------------------------
    |
    | ملاحظة مهمة (رُسوخ): الإطار يسجّل مسار /storage/{path} تلقائياً لأي قرص
    | local فيه 'serve' => true. القرص 'local' الخاص افتراضياً يستخدم نفس
    | الرابط، وكان يحجب قرص 'public' فيرد 403 على صور التخزين. لذلك أوقفنا
    | الخدمة التلقائية هنا، ونتولّى تقديم ملفات storage/app/public بأنفسنا
    | عبر StorageFileController (مسار storage.file) مع فحص الامتدادات.
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim((string) env('APP_URL'), '/').'/storage',
            'visibility' => 'public',
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | روابط الاختصار
    |--------------------------------------------------------------------------
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
