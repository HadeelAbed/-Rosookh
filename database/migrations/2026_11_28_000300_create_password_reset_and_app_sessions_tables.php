<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * جدولا الاستيثاق الناقصان:
     * - password_reset_tokens: رابط «نسيت كلمة المرور» (كان غيابه يسبب خطأ 500).
     * - app_sessions: مخزن جلسات Laravel. لا يمكن استخدام جدول sessions لأن
     *   التطبيق يستخدمه لجلسات الحفظ والتسميع (SESSION_DRIVER=database في الإنتاج).
     */
    public function up(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('app_sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_sessions');
        Schema::dropIfExists('password_reset_tokens');
    }
};
