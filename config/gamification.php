<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Gamification Configuration
    |--------------------------------------------------------------------------
    |
    | Points, levels, badges, and achievements configuration.
    |
    */

    'points' => [
        // Session completion
        'session_complete' => 10,
        'session_perfect' => 25,        // No mistakes in recite
        'session_first_today' => 15,    // First session of the day

        // Memorization
        'ayah_memorized' => 5,
        'page_memorized' => 50,
        'surah_memorized' => 200,
        'juz_memorized' => 500,

        // Review
        'review_completed' => 8,
        'review_streak_3' => 20,
        'review_streak_7' => 50,
        'review_streak_30' => 200,

        // Listening
        'ayah_listened' => 1,
        'surah_listened' => 15,

        // Consistency
        'daily_login' => 5,
        'weekly_streak' => 100,
        'monthly_streak' => 500,
    ],

    'levels' => [
        // Level => min_points
        1 => 0,
        2 => 100,
        3 => 300,
        4 => 600,
        5 => 1000,
        6 => 1500,
        7 => 2100,
        8 => 2800,
        9 => 3600,
        10 => 4500,
        11 => 5500,
        12 => 6600,
        13 => 7800,
        14 => 9100,
        15 => 10500,
        16 => 12000,
        17 => 13600,
        18 => 15300,
        19 => 17100,
        20 => 19000,
        // Formula after 20: previous + (level * 100)
    ],

    'level_titles' => [
        1 => 'مبتدئ',
        2 => 'قارئ',
        3 => 'حافظ مبتدئ',
        4 => 'حافظ مجتهد',
        5 => 'حافظ متمكن',
        6 => 'حافظ متقن',
        10 => 'متمكن',
        15 => 'مُعَلِّم',
        20 => 'شيخ',
    ],

    'badges' => [
        'first_session' => [
            'name' => 'البداية',
            'description' => 'أكملت أول جلسة حفظ',
            'icon' => '🌱',
            'category' => 'milestone',
        ],
        'week_streak' => [
            'name' => 'أسبوع متواصل',
            'description' => 'حفظت كل يوم لمدة أسبوع',
            'icon' => '🔥',
            'category' => 'streak',
        ],
        'month_streak' => [
            'name' => 'شهر متواصل',
            'description' => 'حفظت كل يوم لمدة شهر',
            'icon' => '⭐',
            'category' => 'streak',
        ],
        'first_surah' => [
            'name' => 'أول سورة',
            'description' => 'حفظت أول سورة كاملة',
            'icon' => '📖',
            'category' => 'completion',
        ],
        'first_juz' => [
            'name' => 'أول جزء',
            'description' => 'حفظت جزء كامل من القرآن',
            'icon' => '🏆',
            'category' => 'completion',
        ],
        'perfect_recite' => [
            'name' => 'تسميع مثالي',
            'description' => 'أتممت تسميعاً بدون أخطاء',
            'icon' => '💎',
            'category' => 'quality',
        ],
        'night_owl' => [
            'name' => 'بومة الليل',
            'description' => 'حفظت بعد منتصف الليل',
            'icon' => '🦉',
            'category' => 'fun',
        ],
        'early_bird' => [
            'name' => 'طائر الصباح',
            'description' => 'حفظت قبل الفجر',
            'icon' => '🌅',
            'category' => 'fun',
        ],
        'review_master' => [
            'name' => 'سيد المراجعة',
            'description' => 'أكملت 50 مراجعة',
            'icon' => '🔁',
            'category' => 'review',
        ],
        'listener' => [
            'name' => 'المستمع الشغوف',
            'description' => 'استمعت لـ 100 آية',
            'icon' => '🎧',
            'category' => 'listening',
        ],
    ],

    'child_badges' => [
        'first_star' => [
            'name' => 'نجمة أولى',
            'description' => 'حصلت على أول نجمة',
            'icon' => '⭐',
            'sticker' => 'star_1',
        ],
        'five_stars' => [
            'name' => 'خمس نجوم',
            'description' => 'جمعت 5 نجوم',
            'icon' => '✨',
            'sticker' => 'star_5',
        ],
        'surah_friend' => [
            'name' => 'صديق السورة',
            'description' => 'حفظت سورة قصيرة كاملة',
            'icon' => '📚',
            'sticker' => 'book',
        ],
        'perfect_day' => [
            'name' => 'يوم مثالي',
            'description' => 'أكملت مهمتك اليوم بإتقان',
            'icon' => '🌈',
            'sticker' => 'rainbow',
        ],
        'week_hero' => [
            'name' => 'بطل الأسبوع',
            'description' => 'أنجزت مهامك كل يوم هذا الأسبوع',
            'icon' => '🦸',
            'sticker' => 'cape',
        ],
    ],

    // Child-specific: softer, effort-based
    'child_points' => [
        'task_started' => 3,
        'task_completed' => 10,
        'listen_complete' => 5,
        'repeat_complete' => 5,
        'memorize_attempt' => 8,    // Effort-based
        'recite_attempt' => 10,     // Effort-based
        'daily_login' => 5,
        'sticker_earned' => 2,
    ],

    'child_levels' => [
        1 => 0,      // بذرة
        2 => 50,     // نبتة صغيرة
        3 => 150,    // نبتة نامية
        4 => 300,    // شجرة صغيرة
        5 => 500,    // شجرة مثمرة
        6 => 750,    // بستان صغير
        7 => 1050,   // بستان كبير
        8 => 1400,   // غابة
        9 => 1800,   // واحة
        10 => 2250,  // جنة
    ],

    // مراحل شجرة الطفل: تظهر في صفحة «شجرتي» لتشجيع الاستمرار
    'child_tree_stages' => [
        1 => ['emoji' => '🌱', 'title' => 'بذرة', 'note' => 'غرسنا البذرة باسمك — أول مهمة تكفي لتبدأ النمو.'],
        2 => ['emoji' => '🌿', 'title' => 'نبتة صغيرة', 'note' => 'ظهرت أول ورقة خضراء بعد مثابرتك.'],
        3 => ['emoji' => '🪴', 'title' => 'نبتة نامية', 'note' => 'ساقها تشتدّ كل يوم تسمّع فيه.'],
        4 => ['emoji' => '🌳', 'title' => 'شجرة صغيرة', 'note' => 'صار لك ظلّ صغير يجلس تحته من تحب.'],
        5 => ['emoji' => '🍎', 'title' => 'شجرة مثمرة', 'note' => 'أثمرت شجرتك — ثمارها ما حفظته من كتاب الله.'],
        6 => ['emoji' => '🌳🌳', 'title' => 'بستان صغير', 'note' => 'شجرتان في حديقتك، والرحلة تكبر.'],
        7 => ['emoji' => '🌳🌳🌳', 'title' => 'بستان كبير', 'note' => 'بستان كامل يعبق بريح القرآن.'],
        8 => ['emoji' => '🌲🌲🌲', 'title' => 'غابة', 'note' => 'غابة وارفة من حفظك وتسميعك.'],
        9 => ['emoji' => '🌴', 'title' => 'واحة', 'note' => 'واحة ظليلة يستريح فيها كل من يمرّ.'],
        10 => ['emoji' => '🌸', 'title' => 'جنة', 'note' => 'أعلى مرحلة — جنة من نور، بارك الله فيك.'],
    ],

    'child_level_names' => [
        1 => 'بذرة 🌱',
        2 => 'نبتة صغيرة 🌿',
        3 => 'نبتة نامية 🌱',
        4 => 'شجرة صغيرة 🌳',
        5 => 'شجرة مثمرة 🍎',
        6 => 'بستان صغير 🌳🌳',
        7 => 'بستان كبير 🌳🌳🌳',
        8 => 'غابة 🌲🌲🌲',
        9 => 'واحة 🌴',
        10 => 'جنة 🌸',
    ],

];
