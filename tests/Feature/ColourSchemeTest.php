<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ColourSchemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_flux_accent_uses_the_ink_palette(): void
    {
        $stylesheet = File::get(resource_path('css/app.css'));

        $this->assertStringContainsString('--color-ink-600: #17191c;', $stylesheet);
        $this->assertStringContainsString('--color-accent: var(--color-ink-600);', $stylesheet);
        $this->assertStringContainsString('--color-zinc-500: var(--color-slate-500);', $stylesheet);
    }

    public function test_views_do_not_use_off_palette_gray_or_indigo_classes(): void
    {
        $offPaletteViews = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($file): bool => preg_match('/\b(gray|indigo)-\d/', $file->getContents()) === 1)
            ->map(fn ($file): string => $file->getRelativePathname())
            ->values()
            ->all();

        $this->assertSame([], $offPaletteViews);
    }

    public function test_home_page_renders_without_indigo_classes(): void
    {
        $this->get('/')->assertOk()->assertDontSee('indigo-', false);
    }

    public function test_primary_actions_and_page_background_use_the_ink_accent(): void
    {
        $restaurant = Restaurant::factory()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('bg-ink-50', false)
            ->assertSee('bg-ink-600 px-4 py-2 text-sm font-medium text-white', false);

        $this->get(route('restaurants.view', $restaurant))
            ->assertOk()
            ->assertSee('bg-ink-600 px-4 font-semibold text-white', false);
    }

    public function test_menu_builder_uses_the_ink_accent(): void
    {
        $stylesheet = File::get(resource_path('js/menu-builder/menu-builder.css'));

        $this->assertStringContainsString('--acc:#17191C;', $stylesheet);
        $this->assertStringContainsString('--acc:#F3F4F5;', $stylesheet);
    }
}
