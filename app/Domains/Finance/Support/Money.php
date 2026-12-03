<?php

namespace App\Domains\Finance\Support;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\RecurrenceFrequency;

/**
 * Exact decimal arithmetic for amounts stored as DECIMAL(12,2) strings. Never floats.
 */
final class Money
{
    private const int SCALE = 2;

    /**
     * A stored or summed amount as a two-place decimal string; null and non-numbers count as zero.
     *
     * @return numeric-string
     */
    public static function normalize(mixed $amount): string
    {
        return is_string($amount) && is_numeric($amount) ? bcadd($amount, '0', self::SCALE) : (is_int($amount) ? bcadd((string) $amount, '0', self::SCALE) : '0.00');
    }

    /**
     * @param  numeric-string  $amount
     * @return numeric-string
     */
    public static function atLeastZero(string $amount): string
    {
        return self::isPositive($amount) ? $amount : '0.00';
    }

    /**
     * @param  numeric-string  $amount
     */
    public static function isPositive(string $amount): bool
    {
        return bccomp($amount, '0', self::SCALE) > 0;
    }

    /**
     * @param  numeric-string  $left
     * @param  numeric-string  $right
     * @return numeric-string
     */
    public static function add(string $left, string $right): string
    {
        return bcadd($left, $right, self::SCALE);
    }

    /**
     * @param  list<numeric-string>  $amounts
     * @return numeric-string
     */
    public static function sum(array $amounts): string
    {
        return array_reduce($amounts, fn (string $total, string $amount): string => self::add($total, $amount), '0.00');
    }

    /**
     * @param  numeric-string  $left
     * @param  numeric-string  $right
     * @return numeric-string
     */
    public static function subtract(string $left, string $right): string
    {
        return bcsub($left, $right, self::SCALE);
    }

    /**
     * Whole percent of $part in $whole, capped to 0–100. Null when the whole is not positive.
     *
     * @param  numeric-string  $part
     * @param  numeric-string  $whole
     */
    public static function percent(string $part, string $whole): ?int
    {
        if (bccomp($whole, '0', self::SCALE) <= 0) {
            return null;
        }

        $percent = (int) bcdiv(bcmul($part, '100', self::SCALE), $whole, 0);

        return max(0, min(100, $percent));
    }

    /**
     * The amount spread over $parts, rounded up to the cent so the parts never fall short.
     *
     * @param  numeric-string  $amount
     * @return numeric-string
     */
    public static function perPart(string $amount, int $parts): string
    {
        $exact = bcdiv($amount, (string) max(1, $parts), 4);
        $cents = bcmul($exact, '100', 4);
        $whole = bcadd($cents, '0', 0);

        if (bccomp($cents, $whole, 4) > 0) {
            $whole = bcadd($whole, '1', 0);
        }

        return bcdiv($whole, '100', self::SCALE);
    }

    /**
     * What a repeating amount costs per month on average, to the cent.
     *
     * @param  numeric-string  $amount
     * @return numeric-string
     */
    public static function monthly(string $amount, RecurrenceRule $rule): string
    {
        $perYear = match ($rule->frequency) {
            RecurrenceFrequency::Daily => '365',
            RecurrenceFrequency::Weekly => '52',
            RecurrenceFrequency::Monthly => '12',
            RecurrenceFrequency::Yearly => '1',
        };

        $yearly = bcdiv(bcmul($amount, $perYear, 4), (string) $rule->interval, 4);

        return bcadd(bcdiv($yearly, '12', 4), '0.005', self::SCALE);
    }
}
