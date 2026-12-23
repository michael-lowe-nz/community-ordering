<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HomeScreenAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_describes_a_standalone_app_with_icons(): void
    {
        config(['app.name' => 'Lunch Club']);

        $response = $this->get(route('pwa.manifest'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJson([
                'name' => 'Lunch Club',
                'short_name' => 'Lunch Club',
                'start_url' => '/',
                'display' => 'standalone',
                'background_color' => '#ffffff',
            ]);

        $this->assertSame(['any', 'any', 'maskable'], array_column($response->json('icons'), 'purpose'));
    }

    public function test_every_icon_the_app_points_to_exists(): void
    {
        $manifestIcons = array_column($this->get(route('pwa.manifest'))->json('icons'), 'src');

        foreach ([...$manifestIcons, '/icons/icon.svg', '/apple-touch-icon.png', '/favicon.ico'] as $icon) {
            $this->assertFileExists(public_path($icon));
            $this->assertGreaterThan(0, File::size(public_path($icon)), "{$icon} is empty");
        }

        [$width, $height] = getimagesize(public_path('apple-touch-icon.png'));
        $this->assertSame([180, 180], [$width, $height]);
    }

    public function test_waking_up_page_waits_for_the_server_without_needing_assets(): void
    {
        config(['app.name' => 'Lunch Club']);

        $this->get(route('pwa.waking-up'))
            ->assertOk()
            ->assertSee('Lunch Club')
            ->assertSee('Waking up the app')
            ->assertSee("fetch('/up'", false)
            ->assertDontSee('/build/assets/', false);
    }

    public function test_service_worker_shows_the_waking_up_page_for_slow_page_loads(): void
    {
        $serviceWorker = File::get(public_path('sw.js'));

        $this->assertStringContainsString("const WAKING_UP_URL = '".route('pwa.waking-up', absolute: false)."';", $serviceWorker);
        $this->assertStringContainsString("request.mode !== 'navigate' || request.method !== 'GET'", $serviceWorker);
    }

    public function test_pages_link_the_manifest_and_register_the_service_worker(): void
    {
        $restaurant = Restaurant::factory()->create();

        foreach (['/', route('login'), route('register'), route('restaurants.view', $restaurant)] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
                ->assertSee('<link rel="apple-touch-icon" href="/apple-touch-icon.png">', false)
                ->assertSee("navigator.serviceWorker.register('/sw.js')", false);
        }
    }

    public function test_menu_builder_registers_the_service_worker_and_has_a_theme_colour_for_each_mode(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        $this->actingAs($user)->post(route('restaurants.orders.store', $restaurant));

        $response = $this->get(route('orders.build', $restaurant->orders()->sole()));

        $response->assertOk()
            ->assertSee("navigator.serviceWorker.register('/sw.js')", false)
            ->assertSee('<meta name="theme-color" content="#121315" media="(prefers-color-scheme: dark)">', false);
        $this->assertSame(2, substr_count($response->getContent(), 'name="theme-color"'));
    }
}
