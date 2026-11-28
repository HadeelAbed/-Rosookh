<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_queue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ayah_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_session_id')->nullable()->constrained('sessions')->nullOnDelete();
            $table->foreignId('source_plan_item_id')->nullable()->constrained('plan_items')->nullOnDelete();
            $table->date('due_date');
            $table->unsignedSmallInteger('interval_days')->default(1);
            $table->decimal('ease_factor', 3, 1)->default(2.5);
            $table->unsignedSmallInteger('repetitions')->default(0);
            $table->timestamp('last_reviewed_at')->nullable();
            $table->unsignedTinyInteger('last_rating')->nullable(); // 0-5
            $table->enum('status', ['due', 'overdue', 'completed', 'suspended'])->default('due');
            $table->timestamps();

            $table->index(['user_id', 'status', 'due_date']);
            $table->index('due_date');
            $table->unique(['user_id', 'ayah_id', 'source_session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_queue');
    }
};
