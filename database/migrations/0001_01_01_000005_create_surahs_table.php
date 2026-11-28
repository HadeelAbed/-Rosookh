<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surahs', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('number')->unique(); // 1-114
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('name_transliteration');
            $table->enum('revelation_type', ['meccan', 'medinan']);
            $table->unsignedSmallInteger('ayah_count');
            $table->unsignedSmallInteger('page_start');
            $table->unsignedSmallInteger('page_end');
            $table->unsignedTinyInteger('juz_start');
            $table->unsignedTinyInteger('juz_end');
            $table->unsignedTinyInteger('hizb_start');
            $table->unsignedTinyInteger('hizb_end');
            $table->unsignedTinyInteger('rub_el_hizb_start');
            $table->unsignedTinyInteger('rub_el_hizb_end');
            $table->boolean('bismillah_pre')->default(true);
            $table->unsignedTinyInteger('ruku_count');
            $table->timestamps();

            $table->index('number');
            $table->index('juz_start');
            $table->index('page_start');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surahs');
    }
};
