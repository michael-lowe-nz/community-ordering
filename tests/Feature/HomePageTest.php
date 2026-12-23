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

    public function test_home_page_lists_every_restaurant_in_a_searchable_table(): void
    {
        $restaurants = Restaurant::factory()->count(8)->create();

        $response = $this->get('/')
            ->assertOk()
            ->assertSee('What we ordered')
            ->assertSee('Find a place or dish')
            ->assertSee('type="search"', false);

        foreach ($restaurants as $restaurant) {
            $response->assertSee(route('restaurants.view', $restaurant), false)
                ->assertSee(route('restaurants.start', $restaurant), false);
        }
    }

    public function test_members_start_an_order_straight_from_a_restaurant_row(): void
    {
        $restaurant = Restaurant::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertSee('formaction="'.route('restaurants.orders.store', $restaurant).'"', false)
            ->assertDontSee(route('restaurants.start', $restaurant), false);
    }

    public function test_restaurant_rows_show_when_they_were_last_ordered_from_and_their_order_count(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => 'Pickle Jar']);
        $menuItemId = $restaurant->findOrCreateMenuItem('Margherita')->id;
        $older = Order::factory()->for($restaurant)->create(['participant_count' => 4, 'ordered_at' => '2026-10-01 00:00:00']);
        $newer = Order::factory()->for($restaurant)->create(['participant_count' => 9, 'ordered_at' => '2026-11-01 00:00:00']);
        Order::factory()->for($restaurant)->create(['participant_count' => 30, 'content' => 'Never filled in']);
        foreach ([$older, $newer] as $order) {
            $order->items()->create(['menu_item_id' => $menuItemId, 'quantity' => 1]);
        }

        $this->travelTo('2026-12-01');

        $this->get('/')
            ->assertOk()
            ->assertSeeTextInOrder(['Pickle Jar', '1 Nov', '2']);
    }

    public function test_restaurants_can_be_sorted_by_name_or_most_ordered(): void
    {
        $busy = Restaurant::factory()->create(['name' => 'Zebra Pizza']);
        Restaurant::factory()->create(['name' => 'Apple Cafe']);
        $order = Order::factory()->for($busy)->create();
        $order->items()->create(['menu_item_id' => $busy->findOrCreateMenuItem('Margherita')->id, 'quantity' => 1]);

        $this->get('/')->assertOk()->assertSeeInOrder(['Zebra Pizza', 'Apple Cafe']);
        $this->get('/?sort=name')->assertOk()->assertSeeInOrder(['Apple Cafe', 'Zebra Pizza']);
        $this->get('/?sort=-name')->assertOk()->assertSeeInOrder(['Zebra Pizza', 'Apple Cafe']);
        $this->get('/?sort=-popular')->assertOk()->assertSeeInOrder(['Apple Cafe', 'Zebra Pizza']);
        $this->get('/?sort=nonsense')->assertOk()->assertSeeInOrder(['Zebra Pizza', 'Apple Cafe']);
    }

    public function test_sorting_by_last_ordered_puts_undated_and_never_ordered_places_last(): void
    {
        $never = Restaurant::factory()->create(['name' => 'Never Been']);
        $undated = Restaurant::factory()->create(['name' => 'Old Notes']);
        $recent = Restaurant::factory()->create(['name' => 'Last Week']);
        foreach ([[$undated, ['ordered_at' => null, 'history_position' => 1]], [$recent, ['ordered_at' => '2026-10-01 00:00:00']]] as [$restaurant, $attributes]) {
            Order::factory()->for($restaurant)->create($attributes)
                ->items()->create(['menu_item_id' => $restaurant->findOrCreateMenuItem('Margherita')->id, 'quantity' => 1]);
        }

        $this->get('/?sort=recent')->assertOk()->assertSeeInOrder([$recent->name, $undated->name, 'Undated', $never->name]);
    }

    public function test_the_search_covers_dishes_and_survives_sorting(): void
    {
        Restaurant::factory()->create(['name' => 'K.C Cafe'])->findOrCreateMenuItem('Mapo Tofu');

        $this->get('/?q=mapo&sort=name')
            ->assertOk()
            ->assertSee('value="mapo"', false)
            ->assertSee('Mapo Tofu');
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
