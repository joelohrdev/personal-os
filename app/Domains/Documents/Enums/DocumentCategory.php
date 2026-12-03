<?php

namespace App\Domains\Documents\Enums;

enum DocumentCategory: string
{
    case Identity = 'identity';
    case Insurance = 'insurance';
    case Medical = 'medical';
    case School = 'school';
    case Financial = 'financial';
    case Legal = 'legal';
    case Vehicle = 'vehicle';
    case Home = 'home';
    case Receipt = 'receipt';
    case Warranty = 'warranty';
    case Manual = 'manual';
    case Other = 'other';
}
