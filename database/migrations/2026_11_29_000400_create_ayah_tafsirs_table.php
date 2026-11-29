<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ayah_tafsirs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ayah_id')->constrained('ayahs')->cascadeOnDelete();

            // adult: التفسير الميسّر للبالغين | kids: تفسير مبسّط للأطفال برسومات
            $table->string('audience', 20)->default('adult');

            $table->longText('text');
            $table->string('image_path')->nullable(); // صورة توضيحية (لتفسير الأطفال)
            $table->string('source')->nullable();     // مثال: التفسير الميسر

            $table->timestamps();

            $table->unique(['ayah_id', 'audience']);
            $table->index('audience');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ayah_tafsirs');
    }
};
