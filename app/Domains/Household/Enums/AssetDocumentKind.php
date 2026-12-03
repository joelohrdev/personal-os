<?php

namespace App\Domains\Household\Enums;

enum AssetDocumentKind: string
{
    case Receipt = 'receipt';
    case Warranty = 'warranty';
    case Manual = 'manual';
    case Registration = 'registration';
    case Insurance = 'insurance';
    case Other = 'other';
}
