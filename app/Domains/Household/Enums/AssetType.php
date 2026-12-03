<?php

namespace App\Domains\Household\Enums;

enum AssetType: string
{
    case Home = 'home';
    case Vehicle = 'vehicle';
    case Appliance = 'appliance';
    case Electronics = 'electronics';
    case Furniture = 'furniture';
    case Garden = 'garden';
    case Other = 'other';
}
