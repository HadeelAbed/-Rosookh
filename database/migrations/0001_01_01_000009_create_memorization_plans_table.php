<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memorization_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['surah', 'juz', 'page_range', 'custom']);
            $table->foreignId('target_surah_id')->nullable()->constrained('surahs')->nullOnDelete();
            $table->unsignedTinyInteger('target_juz')->nullable();
            $table->unsignedSmallInteger('start_page')->nullable();
            $table->unsignedSmallInteger('end_page')->nullable();
            $table->foreignId('start_ayah_id')->nullable()->constrained('ayahs')->nullOnDelete();
            $table->foreignId('end_ayah_id')->nullable()->constrained('ayahs')->nullOnDelete();
            $table->unsignedSmallInteger('daily_target_ayahs')->default(3);
            $table->unsignedSmallInteger('weekly_target_sessions')->default(5);
            $table->date('start_date');
            $table->date('target_end_date')->nullable();
            $table->date('actual_end_date')->nullable();
            $table->enum('status', ['active', 'paused', 'completed', 'abandoned'])->default('active');
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('start_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memorization_plans');
    }
};
