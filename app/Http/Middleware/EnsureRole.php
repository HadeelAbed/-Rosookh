<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Allow the request when the user has one of the given roles,
     * otherwise send them to the dashboard of their own role.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $allowed = collect($roles)
            ->flatMap(fn (string $role) => explode('|', $role))
            ->map(fn (string $role) => trim($role))
            ->filter()
            ->all();

        if ($user->hasAnyRole($allowed)) {
            return $next($request);
        }

        $dashboard = match (true) {
            $user->hasRole('admin') => 'admin.dashboard',
            $user->hasRole('parent') => 'parent.dashboard',
            $user->hasRole('child') => 'child.dashboard',
            default => 'adult.dashboard',
        };

        // طلبات الكتابة تُرفض صراحةً بدل تحويلها بصمت إلى لوحة التحكم
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            abort(403, 'غير مصرح لك بالوصول لهذه الصفحة');
        }

        if (! Route::has($dashboard) || $request->routeIs($dashboard)) {
            abort(403, 'غير مصرح لك بالوصول لهذه الصفحة');
        }

        return redirect()->route($dashboard);
    }
}
