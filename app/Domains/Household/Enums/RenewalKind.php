<?php

namespace App\Domains\Household\Enums;

enum RenewalKind: string
{
    case Warranty = 'warranty';
    case Registration = 'registration';
    case Insurance = 'insurance';

    public function column(): string
    {
        return $this->value.'_expires_on';
    }

    public function label(): string
    {
        return match ($this) {
            self::Warranty => 'Warranty',
            self::Registration => 'Registration',
            self::Insurance => 'Insurance',
        };
    }
}
