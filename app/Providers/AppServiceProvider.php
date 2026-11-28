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
        $this->definePasswordPolicy();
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
