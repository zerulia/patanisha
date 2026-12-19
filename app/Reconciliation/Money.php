<?php

namespace App\Reconciliation;

use InvalidArgumentException;

/** Amounts are integers in cents. Floats are never used. */
final class Money
{
    public static function parse(string $value): int
    {
        $clean = str_replace([',', ' '], '', trim($value));

        if (! preg_match('/^(\d{1,15})(?:\.(\d{1,2}))?$/', $clean, $m)) {
            throw new InvalidArgumentException("Invalid amount: \"{$value}\"");
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    public static function format(int $cents): string
    {
        $whole = number_format(intdiv($cents, 100));

        return $cents % 100 === 0 ? $whole : $whole.'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
