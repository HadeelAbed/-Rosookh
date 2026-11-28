<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nickname'); // Display name only
            $table->unsignedSmallInteger('birth_year');
            $table->string('avatar_id')->default('avatar_1');
            $table->string('theme_color')->default('#F97316');
            $table->string('companion_id')->default('companion_1');
            $table->unsignedSmallInteger('current_level')->default(1);
            $table->unsignedInteger('total_points')->default(0);
            $table->unsignedInteger('total_stars')->default(0);
            $table->unsignedSmallInteger('current_streak')->default(0);
            $table->unsignedSmallInteger('longest_streak')->default(0);
            $table->timestamp('last_activity_at')->nullable();
            $table->text('parent_notes')->nullable();
            $table->timestamps();

            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_profiles');
    }
};
