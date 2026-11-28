<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * إلزام حسابات الإدارة بتفعيل المصادقة الثنائية قبل استخدام أي صفحة إدارية.
 * الحساب غير المفعّل يُوجَّه إلى صفحة الإعدادات الأمنية فقط.
 */
class EnsureAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasRole('admin') && ! $user->hasTwoFactorEnabled()) {
            if (! $request->routeIs('admin.security.*')) {
                return redirect()
                    ->route('admin.security.index')
                    ->with('error', 'المصادقة الثنائية إلزامية لحسابات الإدارة. فعّلها الآن للمتابعة.');
            }
        }

        return $next($request);
    }
}
