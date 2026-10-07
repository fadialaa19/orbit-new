<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class FundMoney
{
    public const CURRENCIES = ['ILS', 'USD', 'JOD', 'EUR', 'GBP', 'SAR', 'AED', 'QAR', 'KWD', 'TRY'];

    public static function minor(string $value): int
    {
        if (! preg_match('/^(0|[1-9][0-9]{0,7})(?:\.([0-9]{1,2}))?$/', $value, $parts)) {
            throw ValidationException::withMessages(['amount' => __('أدخل مبلغاً موجباً بمنزلتين عشريتين كحد أقصى.')]);
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    public static function rate(string $value): int
    {
        if (! preg_match('/^(0|[1-9][0-9]{0,3})(?:\.([0-9]{1,6}))?$/', $value, $parts)) {
            throw ValidationException::withMessages(['exchange_rate' => __('سعر الصرف غير صالح.')]);
        }
        $rate = (int) $parts[1] * 1000000 + (int) str_pad($parts[2] ?? '', 6, '0');
        if ($rate < 1 || $rate > 1000000000) {
            throw ValidationException::withMessages(['exchange_rate' => __('سعر الصرف غير صالح.')]);
        }

        return $rate;
    }

    public static function convert(int $minor, int $rate): int
    {
        if ($minor > intdiv(PHP_INT_MAX - 500000, $rate)) {
            throw ValidationException::withMessages(['amount' => __('المبلغ خارج الحد المسموح.')]);
        }

        return intdiv($minor * $rate + 500000, 1000000);
    }

    public static function display(int $minor): string
    {
        return number_format(intdiv($minor, 100), 0, '.', '').'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
