<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audio_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recitation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('surah_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ayah_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('file_path'); // URL or local path
            $table->unsignedInteger('duration_ms');
            $table->unsignedInteger('file_size')->nullable();
            $table->string('format')->default('mp3');
            $table->string('quality')->default('128kbps');
            $table->string('checksum')->nullable(); // for verification
            $table->timestamps();

            $table->index(['recitation_id', 'surah_id']);
            $table->index(['recitation_id', 'ayah_id']);
            $table->unique(['recitation_id', 'surah_id', 'ayah_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audio_files');
    }
};
