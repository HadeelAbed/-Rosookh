<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasmee_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('surah_id')->constrained('surahs')->cascadeOnDelete();

            // ما سمّعه المستخدم في هذه السورة: الكلمات الظاهرة، الآيات المتمّمة، موضع الميكروفون، وموضع الاستماع
            $table->json('payload');

            $table->timestamps();

            $table->unique(['user_id', 'surah_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasmee_progress');
    }
};
