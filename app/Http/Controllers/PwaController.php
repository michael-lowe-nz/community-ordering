<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * What the app needs to work as a home screen app: its web manifest, and the
 * "waking up" page the service worker shows while a sleeping server starts.
 */
class PwaController
{
    /** The background behind the app while it launches (ink-50). */
    public const BACKGROUND_COLOUR = '#ffffff';

    /** The browser and status bar colour (the white navigation bar). */
    public const THEME_COLOUR = '#ffffff';

    /** The page colour when the phone is in dark mode. */
    public const DARK_THEME_COLOUR = '#121315';

    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => config('app.name'),
            'short_name' => config('app.name'),
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => self::BACKGROUND_COLOUR,
            'theme_color' => self::THEME_COLOUR,
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], options: JSON_UNESCAPED_SLASHES)->header('Content-Type', 'application/manifest+json');
    }

    /**
     * The service worker saves this page when it installs, and shows it when
     * the server is slow to answer, so the app never opens to a blank screen.
     */
    public function wakingUp(): Response
    {
        return response()->view('waking-up');
    }
}
