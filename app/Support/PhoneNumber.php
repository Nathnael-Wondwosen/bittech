<?php

namespace App\Support;

/** Phone validation that accepts the ways Ethiopians actually write numbers. */
class PhoneNumber
{
    /** 0911 23 45 67 · +251 911 234 567 · 251911234567 · international numbers */
    public const RULE = 'regex:/^\+?[0-9][0-9\s\-().]{7,19}$/';

    public static function normalize(string $phone): string
    {
        return trim(preg_replace('/\s+/', ' ', $phone));
    }

    /** True when two ways of writing a number are the same phone: "0911 23 45 67" = "+251911234567". */
    public static function same(?string $a, ?string $b): bool
    {
        $e164a = static::toE164($a);
        $e164b = static::toE164($b);
        if ($e164a !== null && $e164b !== null) {
            return $e164a === $e164b;
        }

        $digitsA = preg_replace('/\D/', '', (string) $a);

        return $digitsA !== '' && $digitsA === preg_replace('/\D/', '', (string) $b);
    }

    /**
     * International format for SMS gateways: "0911 23 45 67" → "+251911234567".
     * Returns null when the number cannot be interpreted.
     */
    public static function toE164(?string $phone): ?string
    {
        $raw = trim((string) $phone);
        $digits = preg_replace('/\D/', '', $raw);

        $e164 = match (true) {
            $digits === '' => null,
            str_starts_with($raw, '+') => '+'.$digits,
            str_starts_with($digits, '00') => '+'.substr($digits, 2),
            str_starts_with($digits, '251') && strlen($digits) === 12 => '+'.$digits,
            str_starts_with($digits, '0') && strlen($digits) === 10 => '+251'.substr($digits, 1),
            strlen($digits) === 9 && in_array($digits[0], ['7', '9'], true) => '+251'.$digits,
            default => null,
        };

        return $e164 !== null && preg_match('/^\+[1-9]\d{7,14}$/', $e164) ? $e164 : null;
    }
}
