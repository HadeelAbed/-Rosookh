<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SurahSeeder::class,
            RecitationSeeder::class,
            AyahSeeder::class,
            AudioFileSeeder::class,
        ]);
    }
}
