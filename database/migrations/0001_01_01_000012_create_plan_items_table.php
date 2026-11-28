<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('memorization_plans')->cascadeOnDelete();
            $table->foreignId('surah_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('ayah_start');
            $table->unsignedSmallInteger('ayah_end');
            $table->unsignedSmallInteger('ayahs_count');
            $table->date('target_date');
            $table->unsignedInteger('order_index');
            $table->enum('status', ['pending', 'in_progress', 'done', 'needs_review'])->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('session_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['plan_id', 'status']);
            $table->index(['plan_id', 'order_index']);
            $table->index('target_date');
            $table->unique(['plan_id', 'order_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_items');
    }
};
