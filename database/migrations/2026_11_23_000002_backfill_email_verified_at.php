<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * الحسابات الموجودة قبل تفعيل التحقق كانت تعمل بلا تأكيد بريد،
     * فنعدّها موثّقة حتى لا تُحبس خارج الموقع. الحسابات الجديدة وحدها تُطلب منها الموافقة.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        // لا يمكن التراجع: لا نعرف أي الحسابات كان موثّقاً فعلاً قبل الترحيل.
    }
};
