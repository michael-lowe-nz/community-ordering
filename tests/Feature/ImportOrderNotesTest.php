<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportOrderNotesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var list<string>
     */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    public function test_it_imports_a_new_restaurant_with_its_menu_and_orders(): void
    {
        $this->artisan('orders:import', ['source' => $this->writeJson($this->exampleImport())])
            ->expectsOutputToContain('Noodle House (new): 3 menu items created, 0 updated; 2 orders created, 0 already imported')
            ->assertSuccessful();

        $restaurant = Restaurant::where('name', 'Noodle House')->firstOrFail();
        $this->assertSame('import:noodle-house', $restaurant->google_place_id);

        $menu = $restaurant->menus()->sole();
        $this->assertSame('Main Menu', $menu->name);
        $this->assertSame(['Duck Meat Fried Rice', 'Ho Fun', 'Pan Fried Pork Dumplings'], $menu->menuItems()->orderBy('order_index')->pluck('name')->all());

        $dumplings = $menu->menuItems()->where('name', 'Pan Fried Pork Dumplings')->sole();
        $this->assertSame('pcs', $dumplings->unit);
        $this->assertSame(6.0, $dumplings->unit_step);

        [$first, $second] = Order::with('items.menuItem')->orderBy('id')->get();

        $this->assertSame('Takeaway Bonanza', $first->content);
        $this->assertSame(0, $first->participant_count);
        $this->assertSame('pending', $first->verdict);
        $this->assertNull($first->ordered_at);
        $this->assertNull($first->attendees);
        $this->assertSame(
            [['Duck Meat Fried Rice', null, 2.0, 'No egg'], ['Ho Fun', 'Beef Brisket', 1.0, null]],
            $first->items->map(fn ($item): array => [$item->name, $item->variant, $item->quantity, $item->notes])->all(),
        );

        $this->assertSame(8, $second->participant_count);
        $this->assertSame(['Mike', 'Jaq'], $second->attendees);
        $this->assertSame('MY PN T', $second->attendee_notes);
        $this->assertSame('too_much', $second->verdict);
        $this->assertSame('Could do one less', $second->notes);
        $this->assertSame(12.0, $second->items->sole()->quantity);

        $this->assertSame([1, 2], [$first->history_position, $second->history_position], 'Undated orders keep the file order, oldest first.');
    }

    public function test_it_matches_an_existing_restaurant_and_dishes_and_updates_them(): void
    {
        $restaurant = Restaurant::create(['name' => 'Noodle House Cafe', 'google_place_id' => 'seed:noodle-house']);
        $menu = Menu::create(['restaurant_id' => $restaurant->id, 'name' => 'Lunch', 'menu_type' => 'manual', 'is_active' => true]);
        $dumplings = $menu->menuItems()->create(['name' => 'pan fried pork dumplings', 'unit' => 'pcs', 'unit_step' => 5, 'unit_start' => 10, 'order_index' => 0]);

        $import = $this->exampleImport();
        $import['restaurants'][0]['also_known_as'] = ['noodle house cafe'];

        $this->artisan('orders:import', ['source' => $this->writeJson($import)])
            ->expectsOutputToContain('Noodle House Cafe (existing): 2 menu items created, 1 updated; 2 orders created')
            ->assertSuccessful();

        $this->assertSame(1, Restaurant::count());
        $this->assertSame(3, MenuItem::count());
        $this->assertSame(6.0, $dumplings->fresh()->unit_step);
        $this->assertSame(6.0, $dumplings->fresh()->unit_start);
        $this->assertSame($dumplings->id, Order::latest('id')->first()->items->sole()->menu_item_id);
        $this->assertSame(1, $restaurant->menus()->count(), 'New dishes go on the existing menu.');
        $this->assertSame(['pan fried pork dumplings', 'Duck Meat Fried Rice', 'Ho Fun'], $menu->menuItems()->orderBy('order_index')->pluck('name')->all());
    }

    public function test_running_the_same_file_twice_does_not_duplicate_anything(): void
    {
        $import = $this->exampleImport();
        $import['restaurants'][0]['orders'][] = $import['restaurants'][0]['orders'][0];
        $path = $this->writeJson($import);

        $this->artisan('orders:import', ['source' => $path])
            ->expectsOutputToContain('3 orders created, 0 already imported')
            ->assertSuccessful();

        $this->artisan('orders:import', ['source' => $path])
            ->expectsOutputToContain('0 menu items created, 0 updated; 0 orders created, 3 already imported')
            ->assertSuccessful();

        $this->assertSame(3, Order::count());
        $this->assertSame(3, MenuItem::count());
    }

    public function test_a_dry_run_saves_nothing(): void
    {
        $this->artisan('orders:import', ['source' => $this->writeJson($this->exampleImport()), '--dry-run' => true])
            ->expectsOutputToContain('2 orders created')
            ->expectsOutputToContain('Dry run: nothing was saved.')
            ->assertSuccessful();

        $this->assertSame(0, Restaurant::count());
        $this->assertSame(0, MenuItem::count());
        $this->assertSame(0, Order::count());
    }

    public function test_an_order_with_a_dish_missing_from_the_menu_fails_and_saves_nothing(): void
    {
        $import = $this->exampleImport();
        $import['restaurants'][0]['orders'][1]['items'][] = ['dish' => 'Lemon Chicken', 'quantity' => 1];

        $this->artisan('orders:import', ['source' => $this->writeJson($import)])
            ->expectsOutputToContain('Noodle House order #2: "Lemon Chicken" is not on the menu.')
            ->assertFailed();

        $this->assertSame(0, Restaurant::count());
        $this->assertSame(0, Order::count());
    }

    public function test_a_variant_the_dish_does_not_have_fails(): void
    {
        $import = $this->exampleImport();
        $import['restaurants'][0]['orders'][0]['items'][1]['variant'] = 'Chicken';

        $this->artisan('orders:import', ['source' => $this->writeJson($import)])
            ->expectsOutputToContain('"Chicken" is not a variant of Ho Fun (expected one of: Beef Brisket, Beef).')
            ->assertFailed();

        $this->assertSame(0, Order::count());
    }

    public function test_variants_are_matched_regardless_of_case(): void
    {
        $import = $this->exampleImport();
        $import['restaurants'][0]['orders'][0]['items'][1]['variant'] = 'beef brisket';

        $this->artisan('orders:import', ['source' => $this->writeJson($import)])->assertSuccessful();

        $this->assertSame('Beef Brisket', Order::orderBy('id')->first()->items[1]->variant);
    }

    public function test_an_invalid_file_is_rejected_with_its_errors(): void
    {
        $import = $this->exampleImport();
        $import['restaurants'][0]['orders'][0]['verdict'] = 'delicious';
        $import['restaurants'][0]['orders'][1]['items'][0]['quantity'] = 0;

        $this->artisan('orders:import', ['source' => $this->writeJson($import)])
            ->expectsOutputToContain('The file is not valid:')
            ->expectsOutputToContain('restaurants.0.orders.0.verdict is invalid')
            ->expectsOutputToContain('restaurants.0.orders.1.items.0.quantity')
            ->assertFailed();

        $this->assertSame(0, Restaurant::count());
    }

    public function test_a_file_that_is_not_json_is_rejected(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'import');
        $this->files[] = $path;
        file_put_contents($path, 'Mapo Tofu x 2');

        $this->artisan('orders:import', ['source' => $path])
            ->expectsOutputToContain('The file is not valid JSON')
            ->assertFailed();
    }

    public function test_a_missing_file_is_rejected(): void
    {
        $this->artisan('orders:import', ['source' => '/nonexistent/orders.json'])
            ->expectsOutputToContain('Could not read /nonexistent/orders.json.')
            ->assertFailed();
    }

    public function test_orders_can_be_assigned_to_a_user(): void
    {
        $user = User::factory()->create(['email' => 'organiser@example.com']);

        $this->artisan('orders:import', ['source' => $this->writeJson($this->exampleImport()), '--user' => 'organiser@example.com'])
            ->assertSuccessful();

        $this->assertSame([$user->id, $user->id], Order::pluck('user_id')->all());
    }

    public function test_an_unknown_user_is_rejected(): void
    {
        $this->artisan('orders:import', ['source' => $this->writeJson($this->exampleImport()), '--user' => 'nobody@example.com'])
            ->expectsOutputToContain('No user has the email nobody@example.com.')
            ->assertFailed();

        $this->assertSame(0, Order::count());
    }

    public function test_replace_swaps_a_restaurants_menus_and_orders_for_the_file_and_leaves_others_alone(): void
    {
        $restaurant = Restaurant::create(['name' => 'Noodle House', 'google_place_id' => 'place:noodle-house']);
        $oldMenu = Menu::create(['restaurant_id' => $restaurant->id, 'name' => 'Default Menu', 'menu_type' => 'manual', 'is_active' => true]);
        $oldDish = $oldMenu->menuItems()->create(['name' => 'Old Dish', 'order_index' => 0]);
        $oldOrder = Order::factory()->create(['restaurant_id' => $restaurant->id]);
        $oldOrder->items()->create(['menu_item_id' => $oldDish->id, 'quantity' => 1]);

        $otherRestaurant = Restaurant::create(['name' => 'Pizza Place', 'google_place_id' => 'place:pizza']);
        $otherOrder = Order::factory()->create(['restaurant_id' => $otherRestaurant->id]);

        $this->artisan('orders:import', ['source' => $this->writeJson($this->exampleImport()), '--replace' => true])
            ->expectsOutputToContain('Noodle House: deleting 1 existing orders and 1 menu items')
            ->expectsOutputToContain('Noodle House (existing): 3 menu items created, 0 updated; 2 orders created, 0 already imported')
            ->assertSuccessful();

        $this->assertSame('place:noodle-house', $restaurant->fresh()->google_place_id);
        $this->assertModelMissing($oldOrder);
        $this->assertModelMissing($oldDish);
        $this->assertModelMissing($oldMenu);
        $this->assertModelExists($otherOrder);
        $this->assertSame(2, $restaurant->orders()->count());
        $this->assertSame(['Main Menu'], $restaurant->menus()->pluck('name')->all());
    }

    public function test_replace_in_a_dry_run_keeps_the_existing_data(): void
    {
        $restaurant = Restaurant::create(['name' => 'Noodle House', 'google_place_id' => 'place:noodle-house']);
        $oldOrder = Order::factory()->create(['restaurant_id' => $restaurant->id]);

        $this->artisan('orders:import', ['source' => $this->writeJson($this->exampleImport()), '--replace' => true, '--dry-run' => true])
            ->expectsOutputToContain('deleting 1 existing orders')
            ->assertSuccessful();

        $this->assertModelExists($oldOrder);
        $this->assertSame(1, Order::count());
    }

    public function test_orders_keep_their_own_user_and_times(): void
    {
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        $fallback = User::factory()->create(['email' => 'fallback@example.com']);

        $import = $this->exampleImport();
        $import['restaurants'][0]['orders'][0] += ['user' => 'owner@example.com', 'created_at' => '2026-10-21T03:15:29Z'];
        $import['restaurants'][0]['orders'][0]['ordered_at'] = '2026-10-21T03:16:04Z';
        $import['restaurants'][0]['orders'][1]['created_at'] = '2026-11-18 08:00:00';

        $this->artisan('orders:import', ['source' => $this->writeJson($import), '--user' => 'fallback@example.com'])->assertSuccessful();

        [$first, $second] = Order::orderBy('id')->get();
        $this->assertSame($owner->id, $first->user_id);
        $this->assertSame('2026-10-21 03:15:29', $first->created_at->utc()->toDateTimeString());
        $this->assertSame('2026-10-21 03:16:04', $first->ordered_at->utc()->toDateTimeString());

        $this->assertSame($fallback->id, $second->user_id);
        $this->assertNull($second->ordered_at);
        $this->assertSame('2026-11-17 19:00:00', $second->created_at->utc()->toDateTimeString(), 'Times without an offset are New Zealand time.');
    }

    public function test_an_order_user_that_does_not_exist_is_rejected(): void
    {
        $import = $this->exampleImport();
        $import['restaurants'][0]['orders'][0]['user'] = 'nobody@example.com';

        $this->artisan('orders:import', ['source' => $this->writeJson($import)])
            ->expectsOutputToContain('restaurants.0.orders.0.user is invalid')
            ->assertFailed();
    }

    public function test_undated_orders_get_history_positions_and_no_date(): void
    {
        $import = $this->exampleImport();
        $datedOrder = $import['restaurants'][0]['orders'][1];
        $datedOrder['ordered_at'] = '2026-10-21T03:16:04Z';
        $datedOrder['notes'] = 'Dated';
        $import['restaurants'][0]['orders'][2] = $datedOrder;

        $this->artisan('orders:import', ['source' => $this->writeJson($import)])->assertSuccessful();

        [$first, $second, $dated] = Order::orderBy('id')->get();
        $this->assertSame([1, 2, null], [$first->history_position, $second->history_position, $dated->history_position]);
        $this->assertNull($first->ordered_at);
        $this->assertNull($second->ordered_at);
        $this->assertSame('2026-10-21 03:16:04', $dated->ordered_at->utc()->toDateTimeString());
        $this->assertSame('2026-10-21 03:16:04', $dated->created_at->utc()->toDateTimeString());
    }

    public function test_a_later_file_continues_the_restaurants_history(): void
    {
        $this->artisan('orders:import', ['source' => $this->writeJson($this->exampleImport())])->assertSuccessful();

        $import = $this->exampleImport();
        $import['restaurants'][0]['orders'][0]['notes'] = 'From another note';
        $this->artisan('orders:import', ['source' => $this->writeJson($import)])
            ->expectsOutputToContain('1 orders created, 1 already imported')
            ->assertSuccessful();

        $this->assertSame([1, 2, 3], Order::orderBy('id')->pluck('history_position')->all());
    }

    public function test_replace_restarts_the_history(): void
    {
        $path = $this->writeJson($this->exampleImport());
        $this->artisan('orders:import', ['source' => $path])->assertSuccessful();
        $this->artisan('orders:import', ['source' => $path, '--replace' => true])->assertSuccessful();

        $this->assertSame([1, 2], Order::orderBy('id')->pluck('history_position')->all());
    }

    public function test_an_order_with_no_items_is_imported(): void
    {
        $import = $this->exampleImport();
        $import['restaurants'][0]['orders'][1]['items'] = [];

        $this->artisan('orders:import', ['source' => $this->writeJson($import)])->assertSuccessful();

        $this->assertCount(0, Order::orderBy('id')->get()[1]->items);
    }

    /**
     * @return array{restaurants: list<array<string, mixed>>}
     */
    private function exampleImport(): array
    {
        return [
            'version' => 1,
            'restaurants' => [[
                'name' => 'Noodle House',
                'menu' => [
                    'name' => 'Main Menu',
                    'items' => [
                        ['name' => 'Duck Meat Fried Rice', 'tags' => ['Duck', 'Rice']],
                        ['name' => 'Ho Fun', 'tags' => ['Beef', 'Noodles'], 'variants' => ['Beef Brisket', 'Beef']],
                        ['name' => 'Pan Fried Pork Dumplings', 'tags' => ['Pork'], 'unit' => 'pcs', 'unit_step' => 6, 'unit_start' => 6],
                    ],
                ],
                'orders' => [
                    [
                        'title' => 'Takeaway Bonanza',
                        'ordered_at' => null,
                        'participant_count' => null,
                        'attendees' => [],
                        'attendee_notes' => null,
                        'verdict' => null,
                        'notes' => null,
                        'items' => [
                            ['dish' => 'duck meat fried rice', 'quantity' => 2, 'notes' => 'No egg'],
                            ['dish' => 'Ho Fun', 'quantity' => 1, 'variant' => 'Beef Brisket'],
                        ],
                    ],
                    [
                        'participant_count' => 8,
                        'attendees' => ['Mike', 'Jaq'],
                        'attendee_notes' => 'MY PN T',
                        'verdict' => 'too_much',
                        'notes' => 'Could do one less',
                        'items' => [
                            ['dish' => 'Pan Fried Pork Dumplings', 'quantity' => 12],
                        ],
                    ],
                ],
            ]],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function writeJson(array $data): string
    {
        $path = tempnam(sys_get_temp_dir(), 'import');
        $this->files[] = $path;
        file_put_contents($path, json_encode($data));

        return $path;
    }
}
