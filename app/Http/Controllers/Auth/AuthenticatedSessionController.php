<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            Log::warning('Failed login attempt', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
            ]);

            throw ValidationException::withMessages([
                'email' => 'بيانات الدخول غير صحيحة.',
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'هذا الحساب غير مفعّل. تواصل مع الدعم.',
            ]);
        }

        // الحسابات المفعّلة للمصادقة الثنائية تنتقل إلى خطوة التحقق قبل إتمام الدخول
        if ($user->hasTwoFactorEnabled()) {
            Auth::logout();

            $request->session()->put('login.2fa.id', $user->id);
            $request->session()->put('login.2fa.remember', $request->boolean('remember'));
            $request->session()->put('login.2fa.attempts', 0);

            return redirect()->route('two-factor.login');
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended($user->getDashboardRoute());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
