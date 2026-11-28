<?php

namespace Database\Seeders;

use App\Models\Recitation;
use App\Models\Surah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AudioFileSeeder extends Seeder
{
    /**
     * مجلدات التلاوات على verses.quran.com (تسمية موحّدة: sssaaa.mp3).
     */
    protected array $folders = [
        'ar.mishary_alafasy' => 'Alafasy',
        'ar.abdul_basit_murattal' => 'AbdulBaset/Murattal',
        'ar.abdul_basit_mujawwad' => 'AbdulBaset/Mujawwad',
        'ar.minshawi_murattal' => 'Minshawi/Murattal',
    ];

    protected string $baseUrl = 'https://verses.quran.com/';

    public function run(): void
    {
        $this->command?->info('بدء تجهيز روابط الصوت لكل السور...');

        // إعادة البناء بالكامل حتى تصبح كل الروابط مطلقة وصحيحة.
        DB::table('audio_files')->delete();

        $recitations = Recitation::whereIn('slug', array_keys($this->folders))->get()->keyBy('slug');

        if ($recitations->isEmpty()) {
            $this->command?->warn('لا توجد تلاوات. شغّل RecitationSeeder أولاً.');

            return;
        }

        $surahs = Surah::with(['ayahs' => fn ($q) => $q->orderBy('number_in_surah')])
            ->orderBy('number')
            ->get();

        $now = now();
        $total = 0;

        foreach ($recitations as $slug => $recitation) {
            $folder = $this->folders[$slug];
            $rows = [];

            foreach ($surahs as $surah) {
                foreach ($surah->ayahs as $ayah) {
                    $rows[] = [
                        'recitation_id' => $recitation->id,
                        'surah_id' => $surah->id,
                        'ayah_id' => $ayah->id,
                        'file_path' => sprintf(
                            '%s%s/mp3/%03d%03d.mp3',
                            $this->baseUrl,
                            $folder,
                            $surah->number,
                            $ayah->number_in_surah
                        ),
                        'duration_ms' => 0,
                        'file_size' => null,
                        'format' => 'mp3',
                        'quality' => $recitation->quality ?? '128kbps',
                        'checksum' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($rows, 1000) as $chunk) {
                DB::table('audio_files')->insert($chunk);
            }

            $total += count($rows);
            $this->command?->info("  ✓ {$recitation->name_ar}: ".count($rows).' ملف');
        }

        $this->command?->info("تم تجهيز {$total} ملف صوتي.");
    }
}
