<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ayahs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surah_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number_in_surah');
            $table->unsignedInteger('number_in_quran')->unique(); // 1-6236
            $table->text('text_uthmani');       // نص بالرسم العثماني
            $table->text('text_simple');        // نص مبسط للعرض/البحث
            $table->text('text_imlaei')->nullable(); // نص إملائي
            $table->unsignedSmallInteger('page_number');
            $table->unsignedTinyInteger('juz_number');
            $table->unsignedTinyInteger('hizb_number');
            $table->unsignedTinyInteger('rub_el_hizb'); // 1-8
            $table->boolean('sajdah')->default(false);
            $table->enum('sajdah_type', ['recommended', 'obligatory'])->nullable();
            $table->unsignedSmallInteger('ruku_number')->nullable();
            $table->unsignedTinyInteger('manzil_number')->nullable(); // 1-7
            $table->boolean('juz_start_ayah')->default(false);
            $table->boolean('hizb_start_ayah')->default(false);
            $table->boolean('page_start_ayah')->default(false);
            $table->timestamps();

            $table->unique(['surah_id', 'number_in_surah']);
            $table->index('number_in_quran');
            $table->index('page_number');
            $table->index('juz_number');
            $table->index('hizb_number');
            $table->index('sajdah');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ayahs');
    }
};
