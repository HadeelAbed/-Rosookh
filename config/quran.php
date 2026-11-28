<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Quran Content Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Quran text, recitations, and metadata sources.
    |
    */

    'source' => env('QURAN_API_SOURCE', 'quran.com'),

    'default' => [
        'riwayah' => env('QURAN_DEFAULT_RIWAYAH', 'hafs'),
        'script' => env('QURAN_DEFAULT_SCRIPT', 'uthmani'),
        'reciter' => env('QURAN_DEFAULT_RECITER', 'ar.maher_almuaiqly'),
    ],

    'riwayahs' => [
        'hafs' => [
            'name' => 'حفص عن عاصم',
            'name_en' => 'Hafs an Asim',
            'is_default' => true,
        ],
        'warsh' => [
            'name' => 'ورش عن نافع',
            'name_en' => 'Warsh an Nafi',
            'is_default' => false,
        ],
        'qaloon' => [
            'name' => 'قالون عن نافع',
            'name_en' => 'Qalun an Nafi',
            'is_default' => false,
        ],
    ],

    'scripts' => [
        'uthmani' => [
            'name' => 'رسم المصحف العثماني (المدينة النبوية)',
            'name_en' => 'Uthmani Script (Madinah Mushaf)',
            'font' => 'KFGQPC_Uthmanic',
            'is_default' => true,
        ],
        'indopak' => [
            'name' => 'رسم جنوب آسيا',
            'name_en' => 'Indo-Pak Script',
            'font' => 'Amiri_Quran',
            'is_default' => false,
        ],
    ],

    'reciters' => [
        'ar.maher_almuaiqly' => [
            'name' => 'ماهر المعيقلي',
            'style' => 'murattal',
            'quality' => '128kbps',
            'is_default' => true,
        ],
        'ar.hisham_mohamed' => [
            'name' => 'هشام بن محمد',
            'style' => 'murattal',
            'quality' => '128kbps',
            'is_default' => false,
        ],
        'ar.abdul_basit_murattal' => [
            'name' => 'عبد الباسط عبد الصمد (مرتل)',
            'style' => 'murattal',
            'quality' => '128kbps',
            'is_default' => false,
        ],
        'ar.abdul_basit_mujawwad' => [
            'name' => 'عبد الباسط عبد الصمد (مجود)',
            'style' => 'mujawwad',
            'quality' => '128kbps',
            'is_default' => false,
        ],
    ],

    'structure' => [
        'total_surahs' => 114,
        'total_ayahs' => 6236,
        'total_juz' => 30,
        'total_hizb' => 60,
        'total_pages' => 604,
    ],

    'api' => [
        'base_url' => 'https://api.quran.com/api/v4',
        'timeout' => 10,
        'cache_ttl' => 86400, // 24 hours
    ],

];
