<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // milestone, streak, completion, quality, fun, review, listening
            $table->string('badge_key'); // Key from config/gamification.php
            $table->string('title');
            $table->text('description');
            $table->string('icon');
            $table->unsignedInteger('points_awarded')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamp('earned_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'earned_at']);
            $table->unique(['user_id', 'badge_key', 'earned_at']); // Prevent duplicates
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievements');
    }
};
