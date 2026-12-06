<?php

/*
 * "Add sari-sari store items" button (Point of Sale > Items).
 *
 * New owners do not have to type every item by hand. The button copies a ready-made list into THEIR account
 * (they can still edit, hide or delete any of it, and add their own items by hand).
 *
 * Where the list comes from:
 *  1. If an account named below exists and has items, its items are copied (name, price, unit, kind).
 *     Keep that account tidy: it is the "master list" every new owner starts from.
 *  2. Otherwise the 'starter' list further down is used.
 *
 * Only items are copied. No customers, utang, sales or any other data of that account is ever touched or shown.
 */
return [
    // The account whose items are the default list. Matched on the account's name (and email when you set one).
    'template_name'  => env('SARI_SARI_TEMPLATE_NAME', 'Lourdes Pineda'),
    'template_email' => env('SARI_SARI_TEMPLATE_EMAIL', null),

    'starter' => [
        // Noodles
        ['Lucky Me Pancit Canton',       18.00, 'pcs',    'Noodles'],
        ['Lucky Me Beef Mami',           15.00, 'pcs',    'Noodles'],
        ['Payless Pancit Canton',        15.00, 'pcs',    'Noodles'],
        ['Nissin Cup Noodles',           38.00, 'cup',    'Noodles'],
        // Canned goods
        ['Sardines in Tomato Sauce',     26.00, 'can',    'Canned goods'],
        ['Corned Beef 100g',             42.00, 'can',    'Canned goods'],
        ['Meat Loaf',                    24.00, 'can',    'Canned goods'],
        ['Tuna Flakes in Oil',           38.00, 'can',    'Canned goods'],
        ['Evaporated Milk',              28.00, 'can',    'Canned goods'],
        // Rice, eggs, staples
        ['Rice (Well-milled)',           55.00, 'kg',     'Rice & grains'],
        ['Rice (Premium)',               62.00, 'kg',     'Rice & grains'],
        ['Egg (Medium)',                 10.00, 'pcs',    'Dairy & eggs'],
        ['Cooking Oil',                  10.00, 'pcs',    'Condiments & spices'],
        ['White Sugar',                  85.00, 'kg',     'Condiments & spices'],
        ['Iodized Salt',                 12.00, 'pack',   'Condiments & spices'],
        ['Soy Sauce Sachet',              5.00, 'sachet', 'Condiments & spices'],
        ['Vinegar Sachet',                5.00, 'sachet', 'Condiments & spices'],
        ['Fish Sauce (Patis) Sachet',     5.00, 'sachet', 'Condiments & spices'],
        ['Magic Sarap',                   8.00, 'sachet', 'Condiments & spices'],
        ['Ajinomoto',                     3.00, 'sachet', 'Condiments & spices'],
        // Coffee and milk
        ['Kopiko Brown Coffee',           9.00, 'sachet', 'Coffee & milk'],
        ['Nescafe 3-in-1 Original',       8.00, 'sachet', 'Coffee & milk'],
        ['Great Taste White Coffee',      8.00, 'sachet', 'Coffee & milk'],
        ['Milo Sachet',                  11.00, 'sachet', 'Coffee & milk'],
        ['Bear Brand Powdered Milk',     15.00, 'sachet', 'Coffee & milk'],
        // Drinks
        ['Coke Sakto',                   15.00, 'bottle', 'Drinks'],
        ['Coke Mismo',                   22.00, 'bottle', 'Drinks'],
        ['Royal Mismo',                  22.00, 'bottle', 'Drinks'],
        ['Sprite Mismo',                 22.00, 'bottle', 'Drinks'],
        ['C2 Green Tea 500ml',           28.00, 'bottle', 'Drinks'],
        ['Mineral Water 500ml',          15.00, 'bottle', 'Drinks'],
        ['Zesto Juice',                  12.00, 'pcs',    'Drinks'],
        ['Tang Orange',                  10.00, 'sachet', 'Drinks'],
        // Snacks and sweets
        ['Piattos',                      20.00, 'pack',   'Snacks'],
        ['Chippy',                       10.00, 'pack',   'Snacks'],
        ['Nova',                         20.00, 'pack',   'Snacks'],
        ['Oishi Prawn Crackers',         10.00, 'pack',   'Snacks'],
        ['Boy Bawang',                   10.00, 'pack',   'Snacks'],
        ['SkyFlakes Crackers',            9.00, 'pack',   'Snacks'],
        ['Fita Crackers',                10.00, 'pack',   'Snacks'],
        ['Candy',                         1.00, 'pcs',    'Candy & sweets'],
        ['Chocolate Bar',                10.00, 'pcs',    'Candy & sweets'],
        // Bread
        ['Pandesal',                      3.00, 'pcs',    'Bread & bakery'],
        ['Loaf Bread',                   70.00, 'pack',   'Bread & bakery'],
        // Cigarettes
        ['Cigarette (per stick)',        10.00, 'stick',  'Cigarettes'],
        // Household
        ['Surf Powder Sachet',            7.00, 'sachet', 'Household'],
        ['Tide Powder Sachet',            8.00, 'sachet', 'Household'],
        ['Fabric Conditioner Sachet',     8.00, 'sachet', 'Household'],
        ['Dishwashing Liquid Sachet',     7.00, 'sachet', 'Household'],
        ['Bleach (Zonrox) Small',        12.00, 'pcs',    'Household'],
        ['Mosquito Coil',                12.00, 'pcs',    'Household'],
        ['Matches',                       5.00, 'box',    'Household'],
        ['Lighter',                      20.00, 'pcs',    'Household'],
        // Personal care
        ['Bath Soap',                    25.00, 'bar',    'Personal care'],
        ['Shampoo Sachet',                7.00, 'sachet', 'Personal care'],
        ['Conditioner Sachet',            7.00, 'sachet', 'Personal care'],
        ['Toothpaste Sachet',             8.00, 'sachet', 'Personal care'],
        ['Toilet Tissue',                15.00, 'roll',   'Personal care'],
        ['Alcohol 60ml',                 20.00, 'bottle', 'Personal care'],
    ],
];
