<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adult_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('goal_type')->nullable(); // surah, juz, page_range, custom
            $table->json('goal_target')->nullable();
            $table->unsignedSmallInteger('daily_target_ayahs')->default(3);
            $table->unsignedSmallInteger('weekly_target_sessions')->default(5);
            $table->enum('preferred_review_time', ['morning', 'evening', 'night'])->default('evening');
            $table->boolean('reminder_enabled')->default(true);
            $table->time('reminder_time')->default('20:00');
            $table->unsignedInteger('current_streak')->default(0);
            $table->unsignedInteger('longest_streak')->default(0);
            $table->unsignedInteger('total_sessions')->default(0);
            $table->unsignedInteger('total_ayahs_memorized')->default(0);
            $table->timestamp('last_session_at')->nullable();
            $table->timestamps();

            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adult_profiles');
    }
};
