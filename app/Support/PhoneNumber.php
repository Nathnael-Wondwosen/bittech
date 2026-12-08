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
}
