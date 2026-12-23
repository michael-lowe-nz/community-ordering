<?php

namespace Tests\Feature;

use App\Livewire\OrderShow;
use App\Livewire\RestaurantView;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RestaurantAndOrderPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_restaurant_view_lists_recent_orders(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => 'The Noodle House']);
        $menu = Menu::factory()->for($restaurant)->create();
        $menuItem = MenuItem::factory()->for($menu)->create(['name' => 'Mapo tofu']);
        $order = Order::factory()->for($restaurant)->create(['participant_count' => 2, 'content' => 'Friday dinner']);
        $order->items()->create(['menu_item_id' => $menuItem->id, 'quantity' => 1]);

        Livewire::test(RestaurantView::class, ['restaurant' => $restaurant])
            ->assertSee('The Noodle House')
            ->assertDontSee('How much to order')
            ->assertSee('Friday dinner')
            ->assertSee('Mapo tofu')
            ->assertSeeText('2 people')
            ->assertSee(route('orders.show', $order), false);
    }

    public function test_restaurant_view_leaves_out_orders_with_no_dishes(): void
    {
        $restaurant = Restaurant::factory()->create();
        Order::factory()->for($restaurant)->create(['content' => 'Abandoned order']);

        Livewire::test(RestaurantView::class, ['restaurant' => $restaurant])
            ->assertDontSee('Abandoned order')
            ->assertSee('No orders found.');
    }

    public function test_guests_are_asked_to_log_in_to_start_an_order(): void
    {
        $restaurant = Restaurant::factory()->create();

        $this->get(route('restaurants.view', $restaurant))
            ->assertOk()
            ->assertSee('Log in to start an order')
            ->assertSee(route('restaurants.start', $restaurant), false)
            ->assertDontSee(route('restaurants.orders.store', $restaurant), false)
            ->assertDontSee('Your orders');
    }

    public function test_members_can_start_an_order_from_the_restaurant_view(): void
    {
        $restaurant = Restaurant::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('restaurants.view', $restaurant))
            ->assertOk()
            ->assertSee('Start an order')
            ->assertSee(route('restaurants.orders.store', $restaurant), false)
            ->assertSee('Blank order');
    }

    public function test_order_show_is_public_and_leaves_out_an_unknown_verdict(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => 'Public Kitchen']);
        $menu = Menu::factory()->for($restaurant)->create();
        $menuItem = MenuItem::factory()->for($menu)->create(['name' => 'Dumplings']);
        $order = Order::factory()->for($restaurant)->create(['verdict' => 'pending', 'participant_count' => 3]);
        $order->items()->create(['menu_item_id' => $menuItem->id, 'quantity' => 2]);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Public Kitchen')
            ->assertSee('Dumplings')
            ->assertSeeText('2×')
            ->assertSeeText('3 people')
            ->assertSee('Log in to reuse this order')
            ->assertSee(route('orders.reuse', $order), false)
            ->assertDontSee(route('orders.build', $order), false)
            ->assertDontSee('pending')
            ->assertDontSee('Was it enough?')
            ->assertDontSee('How many people?');
    }

    public function test_everyone_sees_whether_there_was_enough(): void
    {
        $restaurant = Restaurant::factory()->create();
        $order = Order::factory()->for($restaurant)->create(['verdict' => 'too_much']);
        $order->items()->create(['menu_item_id' => $restaurant->findOrCreateMenuItem('Dumplings')->id, 'quantity' => 2]);

        $this->get(route('orders.show', $order))->assertOk()->assertSeeText('too much');
        Livewire::test(RestaurantView::class, ['restaurant' => $restaurant])->assertSeeText('too much');
    }

    public function test_owners_record_the_head_count_and_whether_there_was_enough_afterwards(): void
    {
        $owner = User::factory()->create();
        $order = Order::factory()->for(Restaurant::factory())->create(['user_id' => $owner->id, 'participant_count' => 0]);

        $page = Livewire::actingAs($owner)->test(OrderShow::class, ['order' => $order])
            ->assertSee('How many people?')
            ->call('savePeople', 9)
            ->assertSeeText('9 people')
            ->call('saveVerdict', 'just_right');

        $order->refresh();
        $this->assertSame(9, $order->participant_count);
        $this->assertSame('just_right', $order->verdict);
        $this->assertNotNull($order->verdict_captured_at);

        $page->call('saveVerdict', 'just_right')->call('savePeople', null);

        $order->refresh();
        $this->assertSame(0, $order->participant_count);
        $this->assertSame('pending', $order->verdict);
        $this->assertNull($order->verdict_captured_at);
    }

    public function test_head_counts_and_verdicts_are_checked(): void
    {
        $owner = User::factory()->create();
        $order = Order::factory()->for(Restaurant::factory())->create(['user_id' => $owner->id, 'participant_count' => 4]);

        Livewire::actingAs($owner)->test(OrderShow::class, ['order' => $order])->call('savePeople', 100)->assertHasErrors('people');
        Livewire::actingAs($owner)->test(OrderShow::class, ['order' => $order])->call('saveVerdict', 'delicious')->assertStatus(422);
        Livewire::actingAs(User::factory()->create())->test(OrderShow::class, ['order' => $order])->call('savePeople', 5)->assertForbidden();
        Livewire::actingAs(User::factory()->create())->test(OrderShow::class, ['order' => $order])->call('saveVerdict', 'too_much')->assertForbidden();

        $this->assertSame(4, $order->fresh()->participant_count);
    }

    public function test_tapping_the_people_heading_switches_between_fewest_and_most(): void
    {
        $restaurant = Restaurant::factory()->create();

        Livewire::test(RestaurantView::class, ['restaurant' => $restaurant])
            ->call('sortByPeople')->assertSet('sort', 'fewest_people')
            ->call('sortByPeople')->assertSet('sort', 'most_people');
    }

    public function test_owners_can_edit_or_reuse_an_order_from_the_order_page(): void
    {
        $owner = User::factory()->create();
        $order = Order::factory()->for(Restaurant::factory())->create(['user_id' => $owner->id]);

        $this->actingAs($owner);

        Livewire::test(OrderShow::class, ['order' => $order])
            ->assertSee(route('orders.build', $order), false)
            ->assertSee(route('orders.duplicate', $order), false);
    }

    public function test_an_unknown_party_size_is_not_shown_as_zero_people(): void
    {
        $order = Order::factory()->for(Restaurant::factory())->create(['participant_count' => 0]);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSeeText('0 people');
    }

    public function test_untitled_orders_are_named_after_when_they_were_ordered(): void
    {
        $order = Order::factory()->for(Restaurant::factory())->create([
            'content' => null,
            'ordered_at' => '2026-11-10 06:30:00', // stored in UTC: 7:30pm Tuesday in Wellington
        ]);

        $this->assertSame('Tuesday night', $order->title);
    }

    public function test_untitled_orders_are_named_in_the_display_timezone(): void
    {
        config(['app.display_timezone' => 'UTC']);

        $order = Order::factory()->for(Restaurant::factory())->create([
            'content' => null,
            'ordered_at' => '2026-11-10 06:30:00',
        ]);

        $this->assertSame('Tuesday morning', $order->title);
    }

    public function test_receipts_show_the_date_in_new_zealand_time(): void
    {
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for(Menu::factory()->for($restaurant))->create();
        $order = Order::factory()->for($restaurant)->create([
            'content' => 'Friday dinner',
            'ordered_at' => '2026-11-12 18:00:00', // UTC Thursday evening is Friday 7am in Wellington
        ]);
        $order->items()->create(['menu_item_id' => $menuItem->id, 'quantity' => 1]);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Fri 13 Nov 2026')
            ->assertDontSee('Thu 12 Nov 2026');
    }

    public function test_orders_with_no_date_are_listed_after_dated_ones(): void
    {
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for(Menu::factory()->for($restaurant))->create();

        $undated = Order::factory()->for($restaurant)->create(['content' => 'From the old notes', 'ordered_at' => null, 'history_position' => 1]);
        $dated = Order::factory()->for($restaurant)->create(['content' => 'Last Friday', 'ordered_at' => '2025-11-14 06:00:00']);
        foreach ([$undated, $dated] as $order) {
            $order->items()->create(['menu_item_id' => $menuItem->id, 'quantity' => 1]);
        }

        Livewire::test(RestaurantView::class, ['restaurant' => $restaurant])
            ->assertSeeInOrder(['Last Friday', 'From the old notes'])
            ->assertSeeInOrder(['Fri 14 Nov 2025', 'Last Friday', 'From the old notes'])
            ->assertDontSee('Date not noted');
    }

    public function test_orders_saved_before_ordered_at_existed_sort_by_when_they_were_created(): void
    {
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for(Menu::factory()->for($restaurant))->create();

        $older = Order::factory()->for($restaurant)->create(['content' => 'Last month', 'ordered_at' => '2026-10-01 06:00:00']);
        $legacy = Order::factory()->for($restaurant)->create(['content' => 'Saved without ordered_at', 'ordered_at' => null, 'created_at' => '2026-10-21 03:00:00']);
        $notes = Order::factory()->for($restaurant)->create(['content' => 'From the old notes', 'ordered_at' => null, 'history_position' => 1]);
        foreach ([$older, $legacy, $notes] as $order) {
            $order->items()->create(['menu_item_id' => $menuItem->id, 'quantity' => 1]);
        }

        Livewire::test(RestaurantView::class, ['restaurant' => $restaurant])
            ->assertSeeInOrder(['Saved without ordered_at', 'Last month', 'From the old notes']);
    }

    public function test_undated_past_orders_come_last_newest_first_and_are_called_past_orders(): void
    {
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for(Menu::factory()->for($restaurant))->create();

        $oldest = Order::factory()->for($restaurant)->create(['content' => null, 'ordered_at' => null, 'history_position' => 1]);
        $older = Order::factory()->for($restaurant)->create(['content' => 'Top of the notes', 'ordered_at' => null, 'history_position' => 2]);
        $dated = Order::factory()->for($restaurant)->create(['content' => 'Last Friday', 'ordered_at' => '2025-11-14 06:00:00']);
        foreach ([$oldest, $older, $dated] as $order) {
            $order->items()->create(['menu_item_id' => $menuItem->id, 'quantity' => 1]);
        }

        $this->assertSame('Past order', $oldest->title);

        Livewire::test(RestaurantView::class, ['restaurant' => $restaurant])
            ->assertSeeInOrder(['Last Friday', 'Top of the notes', 'Past order']);

        $this->get(route('orders.show', $oldest))
            ->assertOk()
            ->assertSee('Past order')
            ->assertDontSee(now()->format('D j M Y'));
    }

    public function test_receipts_total_the_metres_of_pizza_ordered(): void
    {
        $restaurant = Restaurant::factory()->create();
        $menu = Menu::factory()->for($restaurant)->create();
        $pizza = MenuItem::factory()->for($menu)->create(['name' => 'Amore', 'unit' => MenuItem::UNIT_METRES]);
        $fries = MenuItem::factory()->for($menu)->create(['name' => 'Fries']);
        $order = Order::factory()->for($restaurant)->create(['participant_count' => 3, 'ordered_at' => now()]);
        $order->items()->createMany([
            ['menu_item_id' => $pizza->id, 'quantity' => 0.75],
            ['menu_item_id' => $fries->id, 'quantity' => 2],
        ]);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSeeText('0.75m pizza')
            ->assertSee('0.25m each')
            ->assertSeeText('2×');
    }

    public function test_receipts_leave_out_metres_when_nothing_is_sold_by_the_metre(): void
    {
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for(Menu::factory()->for($restaurant))->create();
        $order = Order::factory()->for($restaurant)->create();
        $order->items()->create(['menu_item_id' => $menuItem->id, 'quantity' => 2]);

        $this->get(route('orders.show', $order))->assertOk()->assertDontSeeText('m pizza');
    }

    public function test_receipts_count_the_dishes_ordered_and_how_many_each(): void
    {
        $restaurant = Restaurant::factory()->create();
        $menu = Menu::factory()->for($restaurant)->create();
        $pizza = MenuItem::factory()->for($menu)->create(['unit' => MenuItem::UNIT_METRES]);
        $dumplings = MenuItem::factory()->for($menu)->create();
        $noodles = MenuItem::factory()->for($menu)->create();
        $order = Order::factory()->for($restaurant)->create(['participant_count' => 4]);
        $order->items()->createMany([
            ['menu_item_id' => $pizza->id, 'quantity' => 1.5],
            ['menu_item_id' => $dumplings->id, 'quantity' => 3],
            ['menu_item_id' => $noodles->id, 'quantity' => 2],
        ]);

        Livewire::test(RestaurantView::class, ['restaurant' => $restaurant])
            ->assertSeeTextInOrder(['4 people', '1.5m', '5 dishes', '3×', '2×'])
            ->assertDontSeeText('1.3 each');

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSeeText('4 people')
            ->assertSeeText('5 dishes')
            ->assertSeeText('1.3 each')
            ->assertSeeText('1.5m pizza');
    }

    public function test_order_cards_summarise_the_first_eight_dishes_and_list_them_all_when_opened(): void
    {
        $restaurant = Restaurant::factory()->create();
        $menu = Menu::factory()->for($restaurant)->create();
        $order = Order::factory()->for($restaurant)->create();
        foreach (range(1, 10) as $position) {
            $menuItem = MenuItem::factory()->for($menu)->create(['name' => "Dish number {$position}"]);
            $order->items()->create(['menu_item_id' => $menuItem->id, 'quantity' => 1, 'position' => $position]);
        }

        Livewire::test(RestaurantView::class, ['restaurant' => $restaurant])
            ->assertSeeInOrder(['Dish number 8', '+2 more', 'Dish number 9', 'Dish number 10'])
            ->assertSeeText('10 dishes');
    }

    public function test_receipts_count_a_single_dish_in_the_singular(): void
    {
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for(Menu::factory()->for($restaurant))->create();
        $order = Order::factory()->for($restaurant)->create(['participant_count' => 0]);
        $order->items()->create(['menu_item_id' => $menuItem->id, 'quantity' => 1]);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSeeText('1 dish')
            ->assertDontSeeText('1 dishes')
            ->assertDontSeeText('each');
    }

    public function test_receipts_leave_out_the_dish_count_when_only_pizza_was_ordered(): void
    {
        $restaurant = Restaurant::factory()->create();
        $pizza = MenuItem::factory()->for(Menu::factory()->for($restaurant))->create(['unit' => MenuItem::UNIT_METRES]);
        $order = Order::factory()->for($restaurant)->create(['participant_count' => 2]);
        $order->items()->create(['menu_item_id' => $pizza->id, 'quantity' => 1]);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSeeText('1m pizza')
            ->assertDontSee('data-test="dish-count"', false);
    }

    public function test_pages_do_not_switch_form_fields_to_dark_mode(): void
    {
        $owner = User::factory()->create();
        $order = Order::factory()->for(Restaurant::factory())->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('order-notes', false)
            ->assertDontSee('color-scheme: dark', false)
            ->assertDontSee('applyAppearance', false)
            ->assertSee('<meta name="color-scheme" content="light">', false);
    }

    public function test_the_notes_box_is_large_enough_that_phones_do_not_zoom_in(): void
    {
        $owner = User::factory()->create();
        $order = Order::factory()->for(Restaurant::factory())->create(['user_id' => $owner->id]);

        Livewire::actingAs($owner)
            ->test(OrderShow::class, ['order' => $order])
            ->assertSeeHtml('id="order-notes"')
            ->assertSeeHtml('bg-white text-base text-zinc-900 focus:border-zinc-500 focus:ring-zinc-300 sm:text-sm');
    }

    public function test_restaurant_orders_open_in_place_with_reuse_and_full_order_links(): void
    {
        $restaurant = Restaurant::factory()->create();
        $order = Order::factory()->for($restaurant)->create(['participant_count' => 6, 'notes' => 'Two slices left.']);
        $order->items()->create(['menu_item_id' => $restaurant->findOrCreateMenuItem('Dumplings')->id, 'quantity' => 2]);

        $this->get(route('restaurants.view', $restaurant))
            ->assertOk()
            ->assertSee('aria-controls="order-'.$order->id.'-details"', false)
            ->assertSee('Two slices left.')
            ->assertSee(route('orders.reuse', $order), false)
            ->assertSeeText('Full order')
            ->assertSee(route('orders.show', $order), false);
    }

    public function test_restaurant_orders_can_be_sorted_by_head_count(): void
    {
        $restaurant = Restaurant::factory()->create();
        $menuItemId = $restaurant->findOrCreateMenuItem('Dumplings')->id;
        foreach ([['Small lunch', 3], ['Big dinner', 12], ['Unknown size', 0]] as [$title, $people]) {
            Order::factory()->for($restaurant)->create(['content' => $title, 'participant_count' => $people])
                ->items()->create(['menu_item_id' => $menuItemId, 'quantity' => 1]);
        }

        Livewire::test(RestaurantView::class, ['restaurant' => $restaurant])
            ->set('sort', 'most_people')
            ->assertSeeInOrder(['Big dinner', 'Small lunch', 'Unknown size'])
            ->set('sort', 'fewest_people')
            ->assertSeeInOrder(['Small lunch', 'Big dinner', 'Unknown size']);
    }
}
