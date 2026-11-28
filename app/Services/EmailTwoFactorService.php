<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\TwoFactorCodeEmail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * العامل الثاني عبر البريد: رمز من 6 أرقام يُرسل عند كل دخول، صالح 10 دقائق،
 * ويكفي 5 محاولات خاطئة لإلغائه.
 */
class EmailTwoFactorService
{
    public const TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function send(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->key($user), [
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes(self::TTL_MINUTES));

        $user->notify(new TwoFactorCodeEmail($code, self::TTL_MINUTES));
    }

    public function verify(User $user, string $code): bool
    {
        $entry = Cache::get($this->key($user));

        if (! is_array($entry) || ! isset($entry['hash'])) {
            return false;
        }

        if ((int) ($entry['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            Cache::forget($this->key($user));

            return false;
        }

        $code = preg_replace('/\D/', '', $code) ?? '';

        if (strlen($code) !== 6 || ! Hash::check($code, $entry['hash'])) {
            $entry['attempts'] = (int) ($entry['attempts'] ?? 0) + 1;

            Cache::put($this->key($user), $entry, now()->addMinutes(self::TTL_MINUTES));

            return false;
        }

        Cache::forget($this->key($user));

        return true;
    }

    public function isPending(User $user): bool
    {
        return Cache::has($this->key($user));
    }

    /**
     * إخفاء جزء من البريد للعرض: h***@gmail.com
     */
    public function maskedEmail(User $user): string
    {
        [$local, $domain] = array_pad(explode('@', (string) $user->email, 2), 2, '');

        if ($domain === '') {
            return (string) $user->email;
        }

        return mb_substr($local, 0, 1).'***@'.$domain;
    }

    private function key(User $user): string
    {
        return '2fa-email:'.$user->getKey();
    }
}
