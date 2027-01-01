<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Support\MenuBuilderCatalog;
use Database\Seeders\HellPizzaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HellPizzaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_menu_in_the_order_the_site_lists_it(): void
    {
        $this->seed(HellPizzaSeeder::class);

        $catalog = MenuBuilderCatalog::for(Restaurant::where('name', 'Hell Pizza')->sole());

        $this->assertCount(105, $catalog['items']);
        $this->assertSame('Lust', $catalog['items'][0]['name']);
        $this->assertSame(['Double', 'Snack'], $catalog['items'][0]['variants']);
        $this->assertSame('Pizza', $catalog['tags'][0]);

        $lust = MenuItem::where('name', 'Lust')->sole();
        $this->assertSame('23.50', $lust->price);
        $this->assertSame("'96 Originals", $lust->section);
    }

    public function test_seeding_again_does_not_duplicate_anything(): void
    {
        $this->seed(HellPizzaSeeder::class);
        $ids = MenuItem::orderBy('id')->pluck('id')->all();

        $this->seed(HellPizzaSeeder::class);

        $this->assertSame(1, Restaurant::count());
        $this->assertSame($ids, MenuItem::orderBy('id')->pluck('id')->all());
    }

    public function test_it_adds_the_menu_to_a_hell_pizza_already_in_the_app(): void
    {
        $existing = Restaurant::factory()->create(['name' => 'HELL Pizza Karori']);

        $this->seed(HellPizzaSeeder::class);

        $this->assertSame(1, Restaurant::count());
        $this->assertSame(1, $existing->menus()->count());
    }
}
