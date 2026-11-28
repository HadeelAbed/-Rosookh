<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_child', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['pending', 'active', 'revoked'])->default('pending');
            $table->string('invitation_token', 64)->unique()->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('relationship')->default('parent'); // father, mother, guardian, teacher
            $table->timestamps();

            $table->unique(['parent_id', 'child_id']);
            $table->index(['child_id', 'status']);
            $table->index('invitation_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_child');
    }
};
