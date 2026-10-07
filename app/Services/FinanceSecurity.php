<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class FinanceSecurity
{
    public static function secret(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < 32; $i++) {
            $secret .= $alphabet[random_int(0, 31)];
        }

        return $secret;
    }

    public static function code(string $secret, int $counter): string
    {
        $bits = '';
        foreach (str_split(strtoupper($secret)) as $char) {
            $position = strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $char);
            if ($position === false) {
                throw new \InvalidArgumentException('Invalid authenticator secret');
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        for ($i = 0; $i + 8 <= strlen($bits); $i += 8) {
            $key .= chr(bindec(substr($bits, $i, 8)));
        }
        $hash = hash_hmac('sha1', pack('N2', intdiv($counter, 4294967296), $counter % 4294967296), $key, true);
        $offset = ord($hash[19]) & 15;
        $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public static function verify(string $secret, string $code): bool
    {
        if (! preg_match('/^[0-9]{6}$/', $code)) {
            return false;
        }
        $counter = intdiv(now()->timestamp, 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            if (hash_equals(self::code($secret, $counter + $offset), $code)) {
                return true;
            }
        }

        return false;
    }

    public static function confirm(Request $request): void
    {
        $user = $request->user();
        $key = 'finance-confirm:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages(['security' => __('Too many confirmation attempts. Try again in a minute.')]);
        }
        if (! $user->finance_totp_confirmed_at || ! $user->finance_totp_secret) {
            throw ValidationException::withMessages(['security' => __('فعّل المصادقة الثنائية من إعدادات الدعم المالي أولاً.')]);
        }
        $data = $request->validate(['current_password' => 'required|string', 'totp_code' => 'required|string|size:6']);
        if (! Hash::check($data['current_password'], $user->password) || ! self::verify($user->finance_totp_secret, $data['totp_code'])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['security' => __('كلمة المرور أو رمز المصادقة غير صحيح.')]);
        }
        RateLimiter::clear($key);
    }
}
