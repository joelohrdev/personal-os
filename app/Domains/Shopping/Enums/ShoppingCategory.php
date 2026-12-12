<?php

namespace App\Domains\Shopping\Enums;

/**
 * Store sections, in the order most shops are walked. The list is grouped in this order.
 */
enum ShoppingCategory: string
{
    case Produce = 'produce';
    case Bakery = 'bakery';
    case MeatSeafood = 'meat_seafood';
    case DairyEggs = 'dairy_eggs';
    case Deli = 'deli';
    case Frozen = 'frozen';
    case Pantry = 'pantry';
    case Cereal = 'cereal';
    case Snacks = 'snacks';
    case Beverages = 'beverages';
    case Household = 'household';
    case PersonalCare = 'personal_care';
    case Baby = 'baby';
    case Pets = 'pets';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Produce => 'Produce',
            self::Bakery => 'Bakery',
            self::MeatSeafood => 'Meat & seafood',
            self::DairyEggs => 'Dairy & eggs',
            self::Deli => 'Deli',
            self::Frozen => 'Frozen',
            self::Pantry => 'Pantry',
            self::Cereal => 'Cereal',
            self::Snacks => 'Snacks & sweets',
            self::Beverages => 'Drinks',
            self::Household => 'Household',
            self::PersonalCare => 'Personal care',
            self::Baby => 'Baby',
            self::Pets => 'Pets',
            self::Other => 'Other',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $category): array => ['value' => $category->value, 'label' => $category->label()], self::cases());
    }
}
