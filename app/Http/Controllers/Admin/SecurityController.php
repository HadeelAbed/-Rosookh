<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function index(Request $request, TwoFactorService $twoFactor): View
    {
        $user = $request->user();

        return view('admin.security.index', [
            'enabled' => $user->hasTwoFactorEnabled(),
            'pendingSecret' => $user->hasTwoFactorEnabled() ? null : $user->two_factor_secret,
            'provisioningUri' => $user->two_factor_secret
                ? $twoFactor->provisioningUri($user->two_factor_secret, $user->email)
                : null,
            'recoveryCodes' => $request->session()->get('recovery_codes', []),
        ]);
    }

    public function enable(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return back()->with('error', 'المصادقة الثنائية مفعّلة بالفعل.');
        }

        $secret = $user->two_factor_secret ?: $twoFactor->generateSecret();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()
            ->route('admin.security.index')
            ->with('success', 'امسح الرمز أو أدخل المفتاح في تطبيق المصادقة ثم أكّد بالرمز المكوّن من 6 أرقام.');
    }

    public function confirm(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ], [], ['code' => 'رمز التحقق']);

        if (! $user->two_factor_secret) {
            return back()->with('error', 'ابدأ التفعيل أولاً.');
        }

        if (! $twoFactor->verify($user->two_factor_secret, $data['code'])) {
            return back()->with('error', 'الرمز غير صحيح أو انتهت صلاحيته. حاول مرة أخرى.');
        }

        $recoveryCodes = $twoFactor->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $recoveryCodes,
        ])->save();

        Log::info('2FA enabled', ['user_id' => $user->id, 'ip' => $request->ip()]);

        return redirect()
            ->route('admin.security.index')
            ->with('success', 'تم تفعيل المصادقة الثنائية بنجاح.')
            ->with('recovery_codes', $recoveryCodes);
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'password' => ['required', 'string', 'current_password'],
        ], ['password.current_password' => 'كلمة المرور غير صحيحة.'], ['password' => 'كلمة المرور']);

        if (! $user->hasTwoFactorEnabled()) {
            return back()->with('error', 'المصادقة الثنائية غير مفعّلة.');
        }

        $codes = $twoFactor->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return redirect()
            ->route('admin.security.index')
            ->with('success', 'تم توليد رموز احتياطية جديدة، والقديمة لم تعد صالحة.')
            ->with('recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'password' => ['required', 'string', 'current_password'],
        ], ['password.current_password' => 'كلمة المرور غير صحيحة.'], ['password' => 'كلمة المرور']);

        if (! $user->hasTwoFactorEnabled()) {
            return back()->with('error', 'المصادقة الثنائية غير مفعّلة.');
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        Log::warning('2FA disabled', ['user_id' => $user->id, 'ip' => $request->ip()]);

        return back()->with('success', 'تم إيقاف المصادقة الثنائية.');
    }
}
