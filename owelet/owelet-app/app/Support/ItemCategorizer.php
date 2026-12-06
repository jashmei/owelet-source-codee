<?php

namespace App\Support;

class ItemCategorizer
{
    public const OTHER = 'Other';

    /** kind => words / brands (lower case). A word matches whole words only: "egg" does not match "eggplant". */
    private const KINDS = [
        'Load & services' => ['load', 'e-load', 'eload', 'gcash', 'paymaya', 'maya', 'smart', 'globe', 'tnt', 'gomo', 'sun cellular', 'prepaid', 'cash in', 'cash out', 'bills', 'wifi', 'piso wifi'],
        'Cigarettes' => ['cigarette', 'cigarettes', 'yosi', 'marlboro', 'fortune', 'winston', 'camel', 'mighty', 'hope', 'lucky strike', 'philip morris', 'champion', 'tobacco', 'vape', 'lighter', 'rolling paper'],
        'Noodles' => ['noodles', 'noodle', 'pancit', 'pancit canton', 'canton', 'lucky me', 'payless', 'nissin', 'cup noodles', 'mami', 'bihon', 'miswa', 'sotanghon', 'pasta', 'spaghetti', 'macaroni', 'instant noodles', 'quickchow', 'ramen'],
        'Coffee & milk' => ['coffee', 'kopiko', 'nescafe', 'great taste', 'milo', 'bear brand', 'birch tree', 'nido', 'milk', 'creamer', 'coffee mate', 'ovaltine', '3in1', '3-in-1', 'energen', 'cocoa', 'alaska', 'carnation', 'liberty', 'cowhead', 'fresh milk', 'choco drink', 'swiss miss'],
        'Canned goods' => ['sardines', 'sardine', '555', 'ligo', 'mega sardines', 'tuna', 'corned beef', 'argentina', 'century', 'spam', 'luncheon meat', 'meatloaf', 'beef loaf', 'vienna sausage', 'canned', 'delimondo', 'liver spread', 'reno', 'mushroom', 'pineapple tidbits', 'fruit cocktail', 'del monte', 'sweet corn', 'baked beans', 'tomato paste', 'youngs town', "young's town", 'san marino', 'purefoods corned'],
        'Drinks' => ['coke', 'coca cola', 'coca-cola', 'sprite', 'royal', 'pepsi', 'mountain dew', 'c2', 'gatorade', 'juice', 'water', 'mineral water', 'distilled', 'tea', 'iced tea', 'soda', 'soft drink', 'beer', 'red horse', 'san miguel', 'pale pilsen', 'gin', 'ginebra', 'rum', 'tanduay', 'emperador', 'vodka', 'brandy', 'energy drink', 'cobra', 'sting', 'zesto', 'tang', 'bottled', 'wilkins', 'nature spring', '7up', '7-up', 'mirinda', 'pocari', 'yakult', 'smirnoff', 'whisky', 'wine', 'lemonade', 'buko juice', 'sago', "gulaman", 'refreshing', 'pineapple juice', 'minute maid', 'in a can', 'cali', 'monster', 'red bull', 'extra joss', 'cobra', 'cola', 'soda water'],
        'Frozen' => ['hotdog', 'hot dog', 'tocino', 'longganisa', 'nuggets', 'ice cream', 'selecta', 'frozen', 'ice', 'ice candy', 'cdo', 'purefoods', 'bacon', 'ham', 'tapa', 'sausage', 'embutido', 'siomai', 'dumpling', 'tj hotdog', 'tender juicy', 'magnolia'],
        'Snacks' => ['chippy', 'piattos', 'nova', 'oishi', 'pillows', 'mr chips', 'clover', 'chicharon', 'chips', 'chip', 'crackers', 'cracker', 'skyflakes', 'sky flakes', 'fita', 'rebisco', 'biscuit', 'biscuits', 'cookies', 'cookie', 'popcorn', 'nuts', 'peanuts', 'boy bawang', 'cornick', 'potato chips', 'tortillos', 'richeese', 'snack', 'snacks', 'wafer', 'cupcake', 'marty', 'jack n jill', "jack 'n jill", 'lays', 'pringles', 'doritos', 'cheetos', 'rebisco', 'magic flakes', 'hansel', 'lemon square', 'grahams', 'oreo', 'cream-o', 'creamo', 'choco mucho', 'crispy', 'kropek', 'banana chips', 'bread stix', 'tempura'],
        'Candy & sweets' => ['candy', 'candies', 'chocolate', 'choco', 'lollipop', 'bubble gum', 'chewing gum', 'gum', 'mentos', 'hany', 'storck', 'cloud 9', 'curly tops', 'flat tops', 'choc nut', 'maxx', 'halls', 'sweets', 'jelly', 'marshmallow', 'kisses', 'snickers', 'kitkat', 'kit kat', 'toblerone', 'cadbury', 'ferrero', 'goya', 'yema', 'polvoron', 'pastillas'],
        'Condiments & spices' => ['soy sauce', 'toyo', 'suka', 'vinegar', 'patis', 'fish sauce', 'ketchup', 'catsup', 'mang tomas', 'lechon sauce', 'mayonnaise', 'mayo', 'salt', 'asin', 'pepper', 'paminta', 'sugar', 'asukal', 'seasoning', 'magic sarap', 'knorr', 'maggi', 'ajinomoto', 'vetsin', 'oyster sauce', 'tomato sauce', 'sarsa', 'bagoong', 'spice', 'spices', 'cooking oil', 'oil', 'minola', 'baguio oil', 'gravy', 'sinigang mix', 'mix', 'sauce', 'powder mix', 'pandan', 'vanilla', 'baking soda', 'cornstarch', 'flour', 'harina', 'bbq', 'marinade', 'chili', 'sili', 'curry', 'mustard', 'sweet relish', 'pickles', 'peanut butter', 'jam', 'spread', 'honey'],
        'Dairy & eggs' => ['egg', 'eggs', 'itlog', 'cheese', 'eden', 'butter', 'margarine', 'star margarine', 'yogurt', 'cream cheese', 'quickmelt', 'kesong puti'],
        'Bread & bakery' => ['bread', 'pandesal', 'tasty', 'gardenia', 'loaf', 'bun', 'buns', 'cake', 'pastry', 'ensaymada', 'monay', 'pan de coco', 'donut', 'doughnut', 'muffin', 'cupcake', 'bibingka', 'puto', 'kutsinta', 'kakanin', 'suman'],
        'Rice & grains' => ['rice', 'bigas', 'sinandomeng', 'jasmine', 'jasmin', 'oats', 'quaker', 'grains', 'mongo', 'monggo', 'beans', 'corn grits', 'cereal', 'cornflakes', 'corn flakes', 'malunggay', 'sago'],
        'Fruits & vegetables' => ['banana', 'saging', 'apple', 'orange', 'mango', 'mangga', 'onion', 'sibuyas', 'garlic', 'bawang', 'tomato', 'kamatis', 'potato', 'patatas', 'carrot', 'cabbage', 'lemon', 'calamansi', 'vegetable', 'vegetables', 'gulay', 'ampalaya', 'eggplant', 'talong', 'ginger', 'luya', 'pechay', 'kangkong', 'sitaw', 'squash', 'kalabasa', 'sayote', 'okra', 'corn', 'mais', 'pineapple', 'pakwan', 'watermelon', 'papaya', 'grapes', 'fruit', 'fruits', 'coconut', 'buko', 'lettuce', 'cucumber', 'pipino', 'radish', 'labanos', 'spring onion', 'leeks', 'chayote', 'camote', 'gabi', 'ube', 'cassava', 'kamote'],
        'Meat & fish' => ['pork', 'baboy', 'chicken', 'manok', 'beef', 'baka', 'fish', 'isda', 'bangus', 'tilapia', 'galunggong', 'shrimp', 'hipon', 'dried fish', 'daing', 'tuyo', 'danggit', 'squid', 'pusit', 'crab', 'alimango', 'liempo', 'ribs', 'chop', 'lechon', 'adobo', 'meat', 'karne', 'tinapa', 'dilis', 'anchovies', 'pangasius', 'salmon', 'bangus belly'],
        'Household' => ['detergent', 'tide', 'surf', 'ariel', 'downy', 'bleach', 'zonrox', 'joy', 'dishwashing', 'dish soap', 'laundry', 'fabric conditioner', 'fabcon', 'plastic', 'trash bag', 'garbage bag', 'tissue', 'toilet paper', 'toilet', 'candle', 'matches', 'posporo', 'battery', 'batteries', 'bulb', 'light bulb', 'broom', 'walis', 'insecticide', 'baygon', 'off lotion', 'sponge', 'foil', 'aluminum foil', 'tupperware', 'bag', 'charcoal', 'uling', 'lpg', 'gas', 'extension', 'padlock', 'rope', 'twine', 'string', 'glue', 'tape', 'scotch tape', 'ballpen', 'notebook', 'paper', 'envelope', 'scissors', 'cutter', 'pillow', 'towel', 'rag', 'mop', 'dustpan', 'air freshener', 'glade', 'lysol', 'harpic', 'sanicare', 'wipes', 'cleaner', 'polish', 'floor wax', 'sabon panlaba', 'perla', 'champion detergent', 'pride', 'breeze', 'wings', 'tawas', 'mothballs', 'katol', 'mosquito coil', 'lamp', 'lampshade', 'flashlight'],
        'Personal care' => ['shampoo', 'conditioner', 'sunsilk', 'palmolive', 'head and shoulders', 'head & shoulders', 'clear', 'pantene', 'creamsilk', 'cream silk', 'soap', 'safeguard', 'dove', 'toothpaste', 'colgate', 'close up', 'hapee', 'toothbrush', 'deodorant', 'rexona', 'napkin', 'sanitary', 'modess', 'diaper', 'pampers', 'eq', 'cologne', 'perfume', 'lotion', 'alcohol', 'sanitizer', 'cotton', 'razor', 'gillette', 'lipstick', 'powder', 'baby powder', 'johnson', "johnson's", 'efficascent', 'katinko', 'vicks', 'tiger balm', 'medicol', 'biogesic', 'neozep', 'paracetamol', 'medicine', 'tablet', 'vitamins', 'band aid', 'plaster', 'betadine', 'cotton buds', 'earbuds', 'nail cutter', 'comb', 'suklay', 'hair', 'dye', 'gel', 'wax', 'facial', 'whitening', 'kojic', 'rejoice', 'tresemme', 'selsun', 'tsubaki', 'chuchu', 'mask', 'face mask', 'pads', 'wet wipes'],
        'Food' => ['ulam', 'meal', 'lunch', 'silog', 'burger', 'sandwich', 'siopao', 'fries', 'pizza', 'lugaw', 'goto', 'arroz', 'rice meal', 'pares', 'sisig', 'bbq', 'kikiam', 'fishball', 'kwek kwek', 'isaw', 'balut', 'taho', 'halo-halo', 'halo halo', 'turon', 'banana cue', 'camote cue', 'empanada', 'lumpia', 'palabok', 'bihon guisado', 'food', 'pagkain', 'merienda'],
    ];

    /** @var array<string,string>|null word => kind, built once */
    private static ?array $index = null;

    /** The kind for a name ("Lucky Me Pancit Canton" => "Noodles"), or "Other" when nothing matches. */
    public static function guess(?string $name): string
    {
        $text = self::normalise((string) $name);
        if ($text === '') {
            return self::OTHER;
        }

        foreach (self::KINDS as $kind => $words) {
            foreach ($words as $word) {
                $w = self::normalise($word);
                if ($w !== '' && preg_match('/(?<![a-z0-9])' . preg_quote($w, '/') . '(?![a-z0-9])/', $text)) {
                    return $kind;
                }
            }
        }

        return self::OTHER;
    }

    /** All kinds this class knows, in a sensible order. */
    public static function kinds(): array
    {
        return array_merge(array_keys(self::KINDS), [self::OTHER]);
    }

    private static function normalise(string $s): string
    {
        $s = mb_strtolower($s);
        $s = str_replace(['ñ', 'é', 'è', 'á', 'í', 'ó', 'ú'], ['n', 'e', 'e', 'a', 'i', 'o', 'u'], $s);
        $s = preg_replace('/[^a-z0-9&\- ]+/u', ' ', $s);
        return trim(preg_replace('/\s+/', ' ', (string) $s));
    }
}
