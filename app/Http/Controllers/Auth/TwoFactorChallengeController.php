<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailTwoFactorService;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * خطوة التحقق الثانية بعد كلمة المرور، بطريقتين:
 * رمز تطبيق المصادقة (TOTP) أو رمز يُرسل بالبريد.
 */
class TwoFactorChallengeController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.2fa.id')) {
            return redirect()->route('login');
        }

        $user = User::find($request->session()->get('login.2fa.id'));
        $emailTwoFactor = app(EmailTwoFactorService::class);

        return view('auth.two-factor-challenge', [
            'method' => $request->session()->get('login.2fa.method', 'totp'),
            'maskedEmail' => $user ? $emailTwoFactor->maskedEmail($user) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['nullable', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'string', 'max:50'],
        ]);

        $userId = $request->session()->get('login.2fa.id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::find($userId);

        if (! $user || ! $user->is_active || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['login.2fa.id', 'login.2fa.method', 'login.2fa.attempts', 'login.2fa.remember']);

            return redirect()->route('login');
        }

        $attempts = (int) $request->session()->get('login.2fa.attempts', 0);

        if ($attempts >= self::MAX_ATTEMPTS) {
            $request->session()->forget(['login.2fa.id', 'login.2fa.method', 'login.2fa.attempts', 'login.2fa.remember']);
            Log::warning('2FA challenge locked after too many attempts', [
                'user_id' => $user->id,
                'ip' => $request->ip(),
            ]);

            throw ValidationException::withMessages([
                'code' => 'محاولات كثيرة خاطئة. أعد تسجيل الدخول من جديد.',
            ]);
        }

        $method = $request->session()->get('login.2fa.method', $user->twoFactorMethod());

        $verified = false;

        if ($method === 'email') {
            $verified = $request->filled('code')
                && app(EmailTwoFactorService::class)->verify($user, (string) $request->input('code'));
        } elseif ($request->filled('recovery_code')) {
            $verified = $this->consumeRecoveryCode($user, (string) $request->input('recovery_code'), app(TwoFactorService::class));
        } elseif ($request->filled('code')) {
            $verified = app(TwoFactorService::class)->verify((string) $user->two_factor_secret, (string) $request->input('code'));
        }

        if (! $verified) {
            $request->session()->put('login.2fa.attempts', $attempts + 1);
            Log::warning('2FA challenge failed', [
                'user_id' => $user->id,
                'method' => $method,
                'ip' => $request->ip(),
            ]);

            throw ValidationException::withMessages([
                'code' => $method === 'email'
                    ? 'الرمز غير صحيح أو انتهت صلاحيته. يمكنك طلب رمز جديد.'
                    : 'رمز التحقق غير صحيح.',
            ]);
        }

        $remember = (bool) $request->session()->pull('login.2fa.remember', false);

        Auth::login($user, $remember);

        $request->session()->forget(['login.2fa.id', 'login.2fa.method', 'login.2fa.attempts']);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended($user->getDashboardRoute());
    }

    /**
     * إعادة إرسال رمز البريد (بحد أقصى 3 مرات في الدقيقة).
     */
    public function resend(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('login.2fa.id');

        if (! $userId || $request->session()->get('login.2fa.method') !== 'email') {
            return redirect()->route('login');
        }

        $user = User::find($userId);

        if (! $user || ! $user->is_active || $user->twoFactorMethod() !== 'email') {
            return redirect()->route('login');
        }

        $emailTwoFactor = app(EmailTwoFactorService::class);
        $emailTwoFactor->send($user);

        return back()->with('status', 'أرسلنا رمزاً جديداً إلى '.$emailTwoFactor->maskedEmail($user));
    }

    private function consumeRecoveryCode(User $user, string $input, TwoFactorService $twoFactor): bool
    {
        $codes = $user->two_factor_recovery_codes ?? [];

        if (! is_array($codes) || $codes === []) {
            return false;
        }

        $candidate = $twoFactor->normalizeCode($input);

        foreach ($codes as $index => $code) {
            if (hash_equals($code, $candidate)) {
                unset($codes[$index]);

                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                Log::warning('2FA recovery code used', ['user_id' => $user->id, 'remaining' => count($codes)]);

                return true;
            }
        }

        return false;
    }
}
