<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ColourSchemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_flux_accent_uses_the_harbour_palette(): void
    {
        $stylesheet = File::get(resource_path('css/app.css'));

        $this->assertStringContainsString('--color-harbour-600: #3d5f86;', $stylesheet);
        $this->assertStringContainsString('--color-accent: var(--color-harbour-600);', $stylesheet);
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
}
