<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->applyTimezone();
        $this->definePasswordPolicy();
    }

    /**
     * التطبيق كان يعمل على UTC لأن config/app.php لم يكن موجوداً،
     * فكان «اليوم» يبدأ في الرياض متأخراً ٣ ساعات.
     */
    private function applyTimezone(): void
    {
        $timezone = config('app.timezone');

        if (! is_string($timezone) || ! in_array($timezone, timezone_identifiers_list(), true)) {
            return;
        }

        date_default_timezone_set($timezone);
    }

    /**
     * سياسة كلمة المرور: في الإنتاج 10 أحرف على الأقل مع حروف وأرقام،
     * وفي التطوير/الاختبار يبقى الحد الافتراضي حتى لا تتعطل الاختبارات.
     */
    private function definePasswordPolicy(): void
    {
        Password::defaults(function () {
            if ($this->app->isProduction()) {
                return Password::min(10)->letters()->numbers();
            }

            return Password::min(8);
        });
    }
}
