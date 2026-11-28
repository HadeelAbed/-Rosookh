<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recitations', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique(); // e.g., ar.maher_almuaiqly
            $table->string('name');
            $table->string('name_ar');
            $table->enum('style', ['murattal', 'mujawwad', 'teaching']);
            $table->string('quality')->default('128kbps');
            $table->string('source_url')->nullable();
            $table->text('license_info')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recitations');
    }
};
