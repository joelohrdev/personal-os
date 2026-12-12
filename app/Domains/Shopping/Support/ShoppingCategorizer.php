<?php

namespace App\Domains\Shopping\Support;

use App\Domains\Identity\Models\Household;
use App\Domains\Shopping\Enums\ShoppingCategory;
use App\Domains\Shopping\Models\ShoppingCategoryChoice;
use Illuminate\Support\Str;

/**
 * Puts a shopping item in its store section without AI: the household's own past choice for
 * that item wins, then a built-in word list. Two-word phrases ("peanut butter") beat single
 * words, and otherwise the last known word decides, since it usually names the thing
 * ("apple juice" is a drink, "strawberry yogurt" is dairy).
 */
class ShoppingCategorizer
{
    /** @var array<string, list<string>> */
    private const array WORDS = [
        'produce' => [
            'apple', 'banana', 'orange', 'lemon', 'lime', 'grape', 'strawberry', 'blueberry', 'raspberry', 'blackberry', 'berry', 'cherry',
            'peach', 'pear', 'plum', 'nectarine', 'apricot', 'mango', 'pineapple', 'melon', 'watermelon', 'cantaloupe', 'kiwi', 'avocado',
            'grapefruit', 'clementine', 'mandarin', 'pomegranate', 'fig', 'date', 'papaya', 'tomato', 'potato', 'onion', 'garlic', 'ginger',
            'carrot', 'celery', 'cucumber', 'lettuce', 'spinach', 'kale', 'arugula', 'cabbage', 'broccoli', 'cauliflower', 'zucchini',
            'squash', 'pumpkin', 'pepper', 'jalapeno', 'mushroom', 'corn', 'pea', 'bean sprout', 'asparagus', 'eggplant', 'radish', 'beet',
            'leek', 'shallot', 'scallion', 'herb', 'basil', 'cilantro', 'parsley', 'mint', 'dill', 'rosemary', 'thyme', 'salad', 'yam',
            'sweet potato', 'green bean', 'brussels sprout', 'bok choy', 'chard', 'fennel', 'turnip', 'parsnip', 'artichoke', 'okra', 'fruit',
            'vegetable', 'veggie', 'romaine', 'coleslaw', 'sprout',
        ],
        'bakery' => [
            'bread', 'loaf', 'baguette', 'bagel', 'bun', 'roll', 'croissant', 'muffin', 'tortilla', 'pita', 'naan', 'sourdough', 'brioche',
            'english muffin', 'cake', 'pie', 'donut', 'doughnut', 'pastry', 'scone', 'flatbread', 'wrap', 'hamburger bun', 'hot dog bun',
        ],
        'meat_seafood' => [
            'chicken', 'beef', 'pork', 'steak', 'mince', 'ground beef', 'ground turkey', 'turkey', 'lamb', 'bacon', 'sausage', 'ham', 'rib',
            'brisket', 'veal', 'duck', 'fish', 'salmon', 'tuna steak', 'cod', 'tilapia', 'shrimp', 'prawn', 'crab', 'lobster', 'scallop',
            'mussel', 'clam', 'oyster', 'meatball', 'drumstick', 'thigh', 'wing', 'breast', 'tenderloin', 'chop', 'roast', 'hot dog', 'bratwurst',
        ],
        'dairy_eggs' => [
            'milk', 'egg', 'butter', 'cheese', 'cheddar', 'mozzarella', 'parmesan', 'feta', 'brie', 'yogurt', 'yoghurt', 'cream',
            'sour cream', 'cream cheese', 'cottage cheese', 'half',  'creamer', 'kefir', 'ricotta', 'ghee', 'margarine',
            'whipped cream', 'oat milk', 'almond milk', 'soy milk', 'heavy cream', 'buttermilk',
        ],
        'deli' => [
            'salami', 'prosciutto', 'pepperoni', 'deli meat', 'lunch meat', 'sliced turkey', 'sliced ham', 'hummus', 'rotisserie chicken',
            'olive', 'pickle', 'dip', 'pesto', 'guacamole', 'salsa',
        ],
        'frozen' => [
            'frozen', 'ice cream', 'ice', 'popsicle', 'gelato', 'sorbet', 'frozen pizza', 'pizza', 'waffle', 'fish stick', 'nugget',
            'frozen vegetable', 'frozen fruit', 'tater tot', 'fries',
        ],
        'pantry' => [
            'rice', 'pasta', 'spaghetti', 'noodle', 'macaroni', 'flour', 'sugar', 'salt', 'oil', 'olive oil', 'vinegar', 'bean', 'lentil', 'chickpea', 'canned', 'soup', 'broth', 'stock', 'tomato sauce', 'pasta sauce', 'sauce',
            'ketchup', 'mustard', 'mayo', 'mayonnaise', 'peanut butter', 'jam', 'jelly', 'honey', 'syrup', 'maple syrup', 'spice', 'cinnamon',
            'paprika', 'cumin', 'oregano', 'baking soda', 'baking powder', 'yeast', 'vanilla', 'cocoa', 'tuna', 'quinoa', 'couscous',
            'breadcrumb', 'cornstarch', 'soy sauce', 'hot sauce', 'dressing', 'taco shell', 'taco seasoning', 'seasoning', 'nut', 'almond',
            'walnut', 'pecan', 'cashew', 'raisin', 'coconut', 'stuffing', 'gravy', 'mix', 'cake mix', 'pancake mix', 'nutella',
        ],
        'cereal' => [
            'cereal', 'oat', 'oatmeal', 'granola', 'muesli', 'cheerios', 'corn flakes', 'bran flakes', 'frosted flakes', 'rice krispies',
            'raisin bran', 'cream of wheat', 'grits', 'porridge',
        ],
        'snacks' => [
            'chip', 'crisp', 'cracker', 'cookie', 'biscuit', 'pretzel', 'popcorn', 'candy', 'chocolate', 'gum', 'snack', 'granola bar',
            'protein bar', 'bar', 'trail mix', 'gummy', 'marshmallow', 'dessert', 'sweet', 'treat', 'goldfish',
        ],
        'beverages' => [
            'water', 'sparkling water', 'soda', 'pop', 'coke', 'juice', 'orange juice', 'apple juice', 'lemonade', 'coffee', 'tea', 'beer',
            'wine', 'liquor', 'vodka', 'whiskey', 'gin', 'rum', 'kombucha', 'energy drink', 'sports drink', 'gatorade', 'seltzer', 'drink',
            'coffee bean', 'k cup', 'espresso',
        ],
        'household' => [
            'paper towel', 'toilet paper', 'tissue', 'napkin', 'trash bag', 'garbage bag', 'bin bag', 'dish soap', 'dishwasher',
            'detergent', 'laundry', 'fabric softener', 'bleach', 'cleaner', 'spray', 'sponge', 'foil', 'aluminum foil', 'plastic wrap',
            'cling film', 'zip bag', 'ziploc', 'bag', 'battery', 'light bulb', 'bulb', 'candle', 'match', 'lighter', 'wipe', 'mop', 'broom',
            'air freshener', 'dryer sheet', 'pod', 'parchment', 'filter',
        ],
        'personal_care' => [
            'shampoo', 'conditioner', 'soap', 'body wash', 'toothpaste', 'toothbrush', 'floss', 'mouthwash', 'deodorant', 'razor',
            'shaving cream', 'lotion', 'sunscreen', 'tampon', 'pad', 'cotton', 'q tip', 'band aid', 'bandage', 'vitamin', 'medicine',
            'ibuprofen', 'tylenol', 'advil', 'aspirin', 'makeup', 'hair', 'contact solution', 'lip balm', 'chapstick', 'hand soap',
        ],
        'baby' => [
            'diaper', 'nappy', 'baby food', 'formula', 'baby wipe', 'pacifier', 'baby',
        ],
        'pets' => [
            'dog food', 'cat food', 'kibble', 'litter', 'cat litter', 'dog treat', 'cat treat', 'pet', 'dog', 'cat', 'flea', 'chew',
        ],
    ];

    /** @var array<string, string>|null */
    private static ?array $index = null;

    public function categorize(Household $household, string $name): ShoppingCategory
    {
        $remembered = ShoppingCategoryChoice::query()->forHousehold($household)->where('item_key', self::key($name))->first();

        return $remembered === null ? self::guess($name) : $remembered->category;
    }

    /**
     * The built-in guess alone, ignoring anything the household chose.
     */
    public static function guess(string $name): ShoppingCategory
    {
        $words = explode(' ', self::key($name));
        $index = self::index();

        if (in_array('frozen', $words, true)) {
            return ShoppingCategory::Frozen;
        }

        for ($i = count($words) - 2; $i >= 0; $i--) {
            $phrase = $words[$i].' '.$words[$i + 1];

            if (isset($index[$phrase])) {
                return ShoppingCategory::from($index[$phrase]);
            }
        }

        for ($i = count($words) - 1; $i >= 0; $i--) {
            if (isset($index[$words[$i]])) {
                return ShoppingCategory::from($index[$words[$i]]);
            }
        }

        return ShoppingCategory::Other;
    }

    /**
     * The item's name reduced to lower-case singular words, so "2 Bags of Apples!" and "apple"
     * are remembered as the same thing.
     */
    public static function key(string $name): string
    {
        $words = preg_split('/[^\pL]+/u', Str::lower(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode(' ', array_map(self::singular(...), $words));
    }

    private static function singular(string $word): string
    {
        return match (true) {
            strlen($word) <= 3 || str_ends_with($word, 'ss') || str_ends_with($word, 'us') => $word,
            str_ends_with($word, 'ies') => substr($word, 0, -3).'y',
            str_ends_with($word, 'oes'), str_ends_with($word, 'ches'), str_ends_with($word, 'shes'), str_ends_with($word, 'xes') => substr($word, 0, -2),
            str_ends_with($word, 's') => substr($word, 0, -1),
            default => $word,
        };
    }

    /**
     * @return array<string, string>
     */
    private static function index(): array
    {
        if (self::$index === null) {
            self::$index = [];

            foreach (self::WORDS as $category => $words) {
                foreach ($words as $word) {
                    self::$index[self::key($word)] = $category;
                }
            }
        }

        return self::$index;
    }
}
