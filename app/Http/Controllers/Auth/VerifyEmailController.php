<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Notifications\WelcomeEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended($request->user()->getDashboardRoute().'?verified=1');
        }

        $user = $request->user();

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));

            // الترحيب: مرة واحدة فقط، بعد نجاح تأكيد البريد، وبعد إرجاع الصفحة
            defer(function () use ($user) {
                try {
                    $user->notify(new WelcomeEmail);
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        }

        return redirect()->intended($request->user()->getDashboardRoute().'?verified=1');
    }
}
