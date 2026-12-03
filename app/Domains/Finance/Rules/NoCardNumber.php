<?php

namespace App\Domains\Finance\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Rejects text that contains something shaped like a payment card number: 13–19 digits,
 * optionally split by spaces or dashes, that pass the Luhn check. Card numbers are never stored.
 */
class NoCardNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && self::containsCardNumber($value)) {
            $fail(__('Do not store card numbers here.'));
        }
    }

    public static function containsCardNumber(string $text): bool
    {
        preg_match_all('/\d(?:[ -]?\d){12,18}/', $text, $matches);

        foreach ($matches[0] as $match) {
            if (self::passesLuhn(preg_replace('/\D/', '', $match) ?? '')) {
                return true;
            }
        }

        return false;
    }

    private static function passesLuhn(string $digits): bool
    {
        $sum = 0;
        $double = false;

        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $digit = (int) $digits[$i];

            if ($double) {
                $digit *= 2;
                $digit = $digit > 9 ? $digit - 9 : $digit;
            }

            $sum += $digit;
            $double = ! $double;
        }

        return $sum % 10 === 0;
    }
}
