<?php

namespace App\Reconciliation;

final class Phone
{
    /** Returns 255XXXXXXXXX, or null if there is no complete Tanzanian mobile number. */
    public static function normalise(?string $value): ?string
    {
        $clean = preg_replace('/[\s\-()]/', '', (string) $value);

        return preg_match('/^(?:\+?255|0)?([67]\d{8})$/', $clean, $m) ? '255'.$m[1] : null;
    }

    /** Finds a number inside text such as "255712345678 - ASHA JUMA". */
    public static function find(string $text): ?string
    {
        return preg_match('/(?<!\d)(?:\+?255|0)[67]\d{8}(?!\d)/', $text, $m) ? self::normalise($m[0]) : null;
    }
}
