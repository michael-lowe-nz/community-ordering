<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_every_restaurant_without_a_search_box(): void
    {
        $restaurants = Restaurant::factory()->count(8)->create();

        $response = $this->get('/')
            ->assertOk()
            ->assertSee('Our spots')
            ->assertDontSee('Search for a spot')
            ->assertDontSee('type="search"', false);

        foreach ($restaurants as $restaurant) {
            $response->assertSee(route('restaurants.view', $restaurant), false);
        }
    }

    public function test_restaurant_cards_show_their_order_count_and_last_head_count(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => 'Pickle Jar']);
        $menuItemId = $restaurant->findOrCreateMenuItem('Margherita')->id;
        $older = Order::factory()->for($restaurant)->create(['participant_count' => 4, 'ordered_at' => '2026-10-01 00:00:00']);
        $newer = Order::factory()->for($restaurant)->create(['participant_count' => 9, 'ordered_at' => '2026-11-01 00:00:00']);
        Order::factory()->for($restaurant)->create(['participant_count' => 30, 'content' => 'Never filled in']);
        foreach ([$older, $newer] as $order) {
            $order->items()->create(['menu_item_id' => $menuItemId, 'quantity' => 1]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSeeTextInOrder(['Pickle Jar', '2 orders', 'Last time: 9 people'])
            ->assertDontSeeText('30 people');
    }

    public function test_restaurants_can_be_sorted_by_name_or_most_ordered(): void
    {
        $busy = Restaurant::factory()->create(['name' => 'Zebra Pizza']);
        Restaurant::factory()->create(['name' => 'Apple Cafe']);
        $order = Order::factory()->for($busy)->create();
        $order->items()->create(['menu_item_id' => $busy->findOrCreateMenuItem('Margherita')->id, 'quantity' => 1]);

        $this->get('/')->assertOk()->assertSeeInOrder(['Zebra Pizza', 'Apple Cafe']);
        $this->get('/?sort=name')->assertOk()->assertSeeInOrder(['Apple Cafe', 'Zebra Pizza']);
        $this->get('/?sort=nonsense')->assertOk()->assertSeeInOrder(['Zebra Pizza', 'Apple Cafe']);
    }

    public function test_home_page_lists_your_orders_including_empty_ones(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['name' => 'Pickle Jar']);
        $empty = Order::factory()->for($restaurant)->create(['user_id' => $user->id, 'content' => 'Half-started order']);
        $finished = Order::factory()->for($restaurant)->create(['user_id' => $user->id, 'content' => 'Friday lunch']);
        $finished->items()->create(['menu_item_id' => $restaurant->findOrCreateMenuItem('Har Gow')->id, 'quantity' => 3]);
        Order::factory()->for($restaurant)->create(['user_id' => User::factory()->create()->id, 'content' => 'Someone else’s order']);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('id="your-orders"', false)
            ->assertSee('Half-started order')
            ->assertSee(route('orders.build', $empty), false)
            ->assertSee('Friday lunch')
            ->assertSee(route('orders.show', $finished), false)
            ->assertDontSee('Someone else’s order');
    }

    public function test_your_undated_past_orders_are_listed_after_dated_ones_without_a_date(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        $menuItemId = $restaurant->findOrCreateMenuItem('Har Gow')->id;
        $undated = Order::factory()->for($restaurant)->create(['user_id' => $user->id, 'content' => 'From the old notes', 'ordered_at' => null, 'history_position' => 1]);
        $dated = Order::factory()->for($restaurant)->create(['user_id' => $user->id, 'content' => 'Friday lunch', 'ordered_at' => '2025-11-14 00:00:00']);
        foreach ([$undated, $dated] as $order) {
            $order->items()->create(['menu_item_id' => $menuItemId, 'quantity' => 1]);
        }

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Friday lunch', '14 Nov', 'From the old notes', 'Undated']);
    }

    public function test_guests_do_not_see_a_your_orders_section(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="your-orders"', false);
    }
}
