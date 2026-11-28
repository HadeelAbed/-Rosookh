<?php

namespace Database\Seeders;

use App\Models\Surah;
use Illuminate\Database\Seeder;

class SurahSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/surahs.json');

        if (! is_file($path)) {
            $this->command?->error('ملف بيانات السور غير موجود: '.$path);

            return;
        }

        $surahs = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        foreach ($surahs as $surah) {
            Surah::updateOrCreate(['number' => $surah['number']], $surah);
        }

        $this->command?->info(count($surahs).' سورة تم تحميلها بنجاح.');
    }
}
