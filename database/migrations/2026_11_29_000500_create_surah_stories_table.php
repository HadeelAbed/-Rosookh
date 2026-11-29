<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surah_stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surah_id')->unique()->constrained('surahs')->cascadeOnDelete();

            $table->string('tagline')->nullable();      // سطر تشويقي قصير
            $table->longText('story');                  // القصة بصيغة مبسّطة للأطفال
            $table->json('lessons')->nullable();        // الدروس المستفادة
            $table->json('keywords')->nullable();       // كلمات ومعانيها

            $table->string('image_path')->nullable();   // صورة توضيحية للقصة
            $table->string('source')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surah_stories');
    }
};
