<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_ayahs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ayah_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['memorized', 'needs_review', 'skipped'])->default('memorized');
            $table->unsignedTinyInteger('attempts')->default(1);
            $table->boolean('is_perfect')->default(false);
            $table->string('audio_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('review_due_at')->nullable();
            $table->timestamps();

            $table->index(['session_id', 'status']);
            $table->unique(['session_id', 'ayah_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_ayahs');
    }
};
