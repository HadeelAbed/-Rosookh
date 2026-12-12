<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * فهارس لاستعلامات لوحات المتابعة الأكثر تكراراً.
 * بقية الفهارس المطلوبة موجودة في هجرات الجداول الأصلية.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sessions', function (Blueprint $table) {
            // جلسات المستخدم بترتيب زمني (لوحة الكبار/الأطفال)
            $table->index(['user_id', 'started_at']);
        });

        Schema::table('plan_items', function (Blueprint $table) {
            // «ما أنجزه الطفل اليوم»
            $table->index(['status', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::table('plan_items', function (Blueprint $table) {
            $table->dropIndex(['status', 'completed_at']);
        });

        Schema::table('sessions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'started_at']);
        });
    }
};
