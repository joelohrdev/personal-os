<?php

namespace App\Domains\Finance\Http\Requests;

use App\Domains\Finance\Rules\NoCardNumber;

/**
 * Shared rules for money and free text in finance records.
 */
final class MoneyRules
{
    public const string MAX = '9999999999.99';

    /**
     * @return list<mixed>
     */
    public static function amount(string $min = '0'): array
    {
        return ['required', 'decimal:0,2', 'min:'.$min, 'max:'.self::MAX];
    }

    /**
     * @return list<mixed>
     */
    public static function currency(): array
    {
        return ['required', 'string', 'regex:/^[A-Z]{3}$/'];
    }

    /**
     * @return list<mixed>
     */
    public static function text(int $max = 255): array
    {
        return ['nullable', 'string', 'max:'.$max, new NoCardNumber];
    }
}
