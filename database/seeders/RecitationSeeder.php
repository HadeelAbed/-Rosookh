<?php

namespace Database\Seeders;

use App\Models\Recitation;
use Illuminate\Database\Seeder;

class RecitationSeeder extends Seeder
{
    /**
     * تلاوات متوفرة فعلياً في Quran.com API مع معرّفاتها الصحيحة.
     */
    public function run(): void
    {
        $recitations = [
            [
                'slug' => 'ar.mishary_alafasy',
                'name' => 'Mishary Rashid Alafasy',
                'name_ar' => 'مشاري راشد العفاسي',
                'style' => 'murattal',
                'quality' => '128kbps',
                'source_url' => 'https://api.quran.com/api/v4/recitations/7',
                'license_info' => 'Quran.com - Free for non-commercial use',
                'is_active' => true,
                'is_default' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'ar.abdul_basit_murattal',
                'name' => 'Abdul Basit Abdus Samad (Murattal)',
                'name_ar' => 'عبد الباسط عبد الصمد (مرتل)',
                'style' => 'murattal',
                'quality' => '128kbps',
                'source_url' => 'https://api.quran.com/api/v4/recitations/2',
                'license_info' => 'Quran.com - Free for non-commercial use',
                'is_active' => true,
                'is_default' => false,
                'sort_order' => 2,
            ],
            [
                'slug' => 'ar.abdul_basit_mujawwad',
                'name' => 'Abdul Basit Abdus Samad (Mujawwad)',
                'name_ar' => 'عبد الباسط عبد الصمد (مجود)',
                'style' => 'mujawwad',
                'quality' => '128kbps',
                'source_url' => 'https://api.quran.com/api/v4/recitations/1',
                'license_info' => 'Quran.com - Free for non-commercial use',
                'is_active' => true,
                'is_default' => false,
                'sort_order' => 3,
            ],
            [
                'slug' => 'ar.minshawi_murattal',
                'name' => 'Mohamed Siddiq al-Minshawi (Murattal)',
                'name_ar' => 'محمد صديق المنشاوي (مرتل)',
                'style' => 'murattal',
                'quality' => '128kbps',
                'source_url' => 'https://api.quran.com/api/v4/recitations/9',
                'license_info' => 'Quran.com - Free for non-commercial use',
                'is_active' => true,
                'is_default' => false,
                'sort_order' => 4,
            ],
        ];

        foreach ($recitations as $recitation) {
            Recitation::updateOrCreate(['slug' => $recitation['slug']], $recitation);
        }

        // إزالة التلاوات القديمة الخاطئة (ومعها ملفاتها الصوتية عبر cascade).
        Recitation::whereNotIn('slug', array_column($recitations, 'slug'))->get()->each->delete();

        $this->command?->info('تم تحديث التلاوات: '.count($recitations));
    }
}
