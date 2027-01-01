<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Restaurant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds Hell Pizza with the menu listed on hellpizza.nz on 1 January 2027.
 *
 * Prices are the site's "from" prices before a store is chosen; for pizzas
 * that is the Double. Vegetarian and Plant-Based tags are only given to dishes
 * the site lists under those headings. Merch and booze are left out.
 *
 * Safe to run again: dishes are matched by name.
 */
class HellPizzaSeeder extends Seeder
{
    private const MENU_URL = 'https://hellpizza.nz/menu';

    private const PIZZA_SIZES = ['Double', 'Snack'];

    private const DRINK_SIZES = ['330ml', '1.5L'];

    /**
     * Dishes by menu section: [name, price, tags, variants].
     *
     * @var array<string, list<array{0: string, 1: float, 2: list<string>, 3?: list<string>}>>
     */
    private const SECTIONS = [
        "'96 Originals" => [
            ['Lust', 23.5, ['Pizza'], self::PIZZA_SIZES],
            ['Greed', 23.5, ['Pizza'], self::PIZZA_SIZES],
            ['Pride', 23.5, ['Pizza', 'Vegetarian'], self::PIZZA_SIZES],
            ['Creator', 23.5, ['Pizza'], self::PIZZA_SIZES],
            ['Wrath', 23.5, ['Pizza', 'Spicy'], self::PIZZA_SIZES],
            ['Envy', 23.5, ['Pizza'], self::PIZZA_SIZES],
            ['Gluttony', 23.5, ['Pizza'], self::PIZZA_SIZES],
        ],
        'Gourmet Pizza' => [
            ['Morning After Pizza', 26, ['Pizza'], self::PIZZA_SIZES],
            ['Pandemonium', 26, ['Pizza', 'Chicken'], self::PIZZA_SIZES],
            ['Burger Pizza', 26, ['Pizza'], self::PIZZA_SIZES],
            ['Lust Loaded', 26, ['Pizza'], self::PIZZA_SIZES],
            ['Mordor', 26, ['Pizza', 'Chicken'], self::PIZZA_SIZES],
            ['Grimm', 26, ['Pizza', 'Chicken'], self::PIZZA_SIZES],
            ['Cursed', 26, ['Pizza', 'Chicken'], self::PIZZA_SIZES],
            ['The Beast', 26, ['Pizza'], self::PIZZA_SIZES],
            ['The Buffalo', 26, ['Pizza'], self::PIZZA_SIZES],
            ['Half Buffalo Half Beast', 26, ['Pizza'], self::PIZZA_SIZES],
            ['Mischief', 26, ['Pizza', 'Chicken', 'Spicy'], self::PIZZA_SIZES],
            ['Brimstone', 26, ['Pizza', 'Chicken'], self::PIZZA_SIZES],
            ['Trouble', 26, ['Pizza', 'Chicken'], self::PIZZA_SIZES],
            ['Mayhem', 26, ['Pizza', 'Chicken'], self::PIZZA_SIZES],
        ],
        'Super Gourmet' => [
            ['Pizza of Youth', 28.5, ['Pizza'], self::PIZZA_SIZES],
            ['Lust Deluxe', 28.5, ['Pizza'], self::PIZZA_SIZES],
            ['Death by Chicken', 28.5, ['Pizza', 'Chicken'], self::PIZZA_SIZES],
            ['Serpent', 28.5, ['Pizza', 'Seafood'], self::PIZZA_SIZES],
        ],
        'Vegetarian Pizza' => [
            ['Purgatory', 23.5, ['Pizza', 'Vegetarian'], self::PIZZA_SIZES],
            ['Damned', 23.5, ['Pizza', 'Vegetarian'], self::PIZZA_SIZES],
            ['Limbo', 23.5, ['Pizza', 'Vegetarian'], self::PIZZA_SIZES],
            ['Veggie Burger Pizza', 23.5, ['Pizza', 'Vegetarian'], self::PIZZA_SIZES],
            ['Veggie Mischief', 23.5, ['Pizza', 'Vegetarian', 'Spicy'], self::PIZZA_SIZES],
            ['Veggie Wrath', 23.5, ['Pizza', 'Vegetarian', 'Spicy'], self::PIZZA_SIZES],
            ['Veggie Pandemonium', 23.5, ['Pizza', 'Vegetarian'], self::PIZZA_SIZES],
            ['Veggie Grimm', 23.5, ['Pizza', 'Vegetarian'], self::PIZZA_SIZES],
            ['Veggie Mayhem', 23.5, ['Pizza', 'Vegetarian'], self::PIZZA_SIZES],
            ['Veggie Brimstone', 23.5, ['Pizza', 'Vegetarian'], self::PIZZA_SIZES],
            ['Sinister', 23.5, ['Pizza', 'Vegetarian', 'Spicy'], self::PIZZA_SIZES],
        ],
        'Plant-Based Pizza' => [
            ['Plant-Based Pride', 23.5, ['Pizza', 'Vegetarian', 'Plant-Based'], self::PIZZA_SIZES],
            ['Plant-Based Burger Pizza', 23.5, ['Pizza', 'Vegetarian', 'Plant-Based'], self::PIZZA_SIZES],
            ['Plant-Based Damned', 23.5, ['Pizza', 'Vegetarian', 'Plant-Based'], self::PIZZA_SIZES],
            ['Plant-Based Mischief', 23.5, ['Pizza', 'Vegetarian', 'Plant-Based', 'Spicy'], self::PIZZA_SIZES],
            ['Plant-Based Wrath', 23.5, ['Pizza', 'Vegetarian', 'Plant-Based', 'Spicy'], self::PIZZA_SIZES],
            ['Plant-Based Mayhem', 23.5, ['Pizza', 'Vegetarian', 'Plant-Based'], self::PIZZA_SIZES],
            ['Plant-Based Brimstone', 23.5, ['Pizza', 'Vegetarian', 'Plant-Based'], self::PIZZA_SIZES],
            ['Plant-Based Sinister', 23.5, ['Pizza', 'Vegetarian', 'Plant-Based', 'Spicy'], self::PIZZA_SIZES],
            ['Plant-Based Creator', 23.5, ['Pizza', 'Vegetarian', 'Plant-Based'], self::PIZZA_SIZES],
        ],
        'Sides' => [
            ['Corn Bones', 9.5, ['Sides']],
            ['Youth Elixir – Chipotle Apple Hot Honey', 6.66, ['Sides', 'Spicy']],
            ['Hash Sticks', 7.5, ['Sides']],
            ['Crumbed Mozzarella Sticks', 12.5, ['Sides'], ['6', '10']],
            ['Free Range Chicken Tenders', 12.5, ['Sides', 'Chicken']],
            ['Broken Wings 6 Pack', 12.5, ['Sides', 'Chicken']],
            ['Broken Wings 10 Pack', 19.5, ['Sides', 'Chicken']],
            ['Cajun Wedges', 7, ['Sides']],
            ['Plain Wedges', 7, ['Sides']],
            ['Lemon Pepper Wedges', 7, ['Sides']],
            ['Crumbed Camembert', 12.5, ['Sides']],
            ['Corn Nuggets', 8, ['Sides']],
            ['Onion Rings', 8, ['Sides']],
            ['Jalapeno Poppers', 10.5, ['Sides', 'Spicy']],
            ['Prawn Horns', 10, ['Sides', 'Seafood']],
            ['Splatter Platter 1', 37.5, ['Sides', 'Chicken']],
            ['Splatter Platter 2', 37.5, ['Sides', 'Chicken', 'Seafood']],
            ['Garlic Bread', 7, ['Sides']],
            ['Vegan Nuggets', 8.5, ['Sides', 'Vegetarian', 'Plant-Based']],
            ['Gluten Free Garlic Bread', 9, ['Sides', 'Vegetarian', 'Plant-Based']],
            ['Additional Dip', 1.5, ['Sides']],
        ],
        'Anti Pizza' => [
            ['NZ BBQ Pork Ribs', 25, ['Mains']],
            ['Lamb Shank and Mash', 25, ['Mains']],
            ['Spirit Pasta', 14, ['Mains', 'Pasta', 'Chicken']],
            ['Chicken Demon Pasta', 14, ['Mains', 'Pasta', 'Chicken']],
            ['Green Demon Pasta', 14, ['Mains', 'Pasta']],
        ],
        'Salads' => [
            ['Fresh Green Salad', 6, ['Salads']],
            ['Greek Salad', 9.5, ['Salads']],
            ['Chicken Salad', 9.5, ['Salads', 'Chicken']],
            ['Camembert Salad', 9.5, ['Salads']],
        ],
        'Kids' => [
            ['333 - Hellthy Kids Pizza', 7.5, ['Kids', 'Pizza']],
            ['333 - Hellthy Kids Pizza & Drink', 9.5, ['Kids', 'Pizza']],
            ['Plant-Based 333 - Hellthy Kids Pizza', 7.5, ['Kids', 'Pizza', 'Vegetarian', 'Plant-Based']],
            ['Werewolf', 9, ['Kids', 'Chicken']],
        ],
        'Dessert' => [
            ['Unholy Donut', 8.5, ['Dessert'], ['Milk Chocolate', 'Dark Chocolate', 'White Chocolate']],
            ['Chocolate Gelato', 6.5, ['Dessert']],
            ['Sea Salt Caramel Gelato', 6.5, ['Dessert']],
            ['Vanilla Bean Gelato', 6.5, ['Dessert']],
            ['Black Doris Plum Sorbet', 6.5, ['Dessert', 'Vegetarian', 'Plant-Based']],
            ['Cheesecake', 7, ['Dessert']],
            ['Hot Brownie', 7, ['Dessert']],
            ['Unearthly', 9, ['Dessert']],
        ],
        'Drinks' => [
            ['Coke', 4.5, ['Drinks'], self::DRINK_SIZES],
            ['Coke Zero Sugar', 4.5, ['Drinks'], self::DRINK_SIZES],
            ['Sprite', 4.5, ['Drinks'], self::DRINK_SIZES],
            ['Sprite Zero Sugar', 4.5, ['Drinks'], self::DRINK_SIZES],
            ['L&P', 4.5, ['Drinks'], self::DRINK_SIZES],
            ['Bundaberg', 4.5, ['Drinks'], ['375ml', '750ml']],
            ['Fanta', 5.5, ['Drinks']],
            ['Fanta Raspberry', 5.5, ['Drinks']],
            ['Lift', 5.5, ['Drinks']],
            ['Lemon Lime and Bitters', 4.5, ['Drinks']],
            ['Red Bull', 5, ['Drinks']],
            ['Monster Bad Apple', 5.5, ['Drinks']],
            ['Monster Energy Mango Loco', 5.5, ['Drinks']],
            ['Monster Zero Ultra', 5.5, ['Drinks']],
            ['Monster Energy Original', 5.5, ['Drinks']],
            ['Powerade Blue', 5.5, ['Drinks']],
            ['Pump', 4, ['Drinks'], ['400ml', '750ml']],
            ['Kids Keri Apple & Blackcurrant', 3.5, ['Drinks', 'Kids']],
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $restaurant = Restaurant::query()->whereRaw('LOWER(name) LIKE ?', ['hell pizza%'])->orderBy('id')->first()
                ?? Restaurant::create([
                    'name' => 'Hell Pizza',
                    'google_place_id' => 'seed:hell-pizza',
                    'cuisine_type' => 'Pizza',
                    'website' => 'https://hellpizza.nz',
                ]);

            $menu = Menu::updateOrCreate(
                ['restaurant_id' => $restaurant->id, 'name' => 'Main Menu'],
                ['menu_type' => 'manual', 'is_active' => true, 'source_url' => self::MENU_URL],
            );

            $position = 0;

            foreach (self::SECTIONS as $section => $dishes) {
                foreach ($dishes as $dish) {
                    [$name, $price, $tags, $variants] = $dish + [3 => null];

                    $menu->menuItems()->updateOrCreate(['name' => $name], [
                        'price' => $price,
                        'section' => $section,
                        'tags' => $tags,
                        'variants' => $variants,
                        'order_index' => $position++,
                        'is_available' => true,
                    ]);
                }
            }
        });
    }
}
