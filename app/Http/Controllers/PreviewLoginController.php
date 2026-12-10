<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\PreviewLoginLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Passwordless sign-in for preview environments: an allowed address is emailed
 * a signed, single-use link that logs it in, creating the account on the
 * preview's fresh database if needed. Off everywhere else (see
 * config('auth.preview_login')).
 */
class PreviewLoginController
{
    /**
     * Email a sign-in link to the address if it's allowed. The response is the
     * same either way, so the form doesn't reveal which addresses can sign in.
     */
    public function send(Request $request): RedirectResponse
    {
        abort_unless(self::isEnabled(), 404);

        $email = Str::lower(trim((string) $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ])['email']));

        if (self::isAllowed($email)) {
            $minutes = (int) config('auth.preview_login.expire');
            $token = Str::random(64);
            Cache::put(self::cacheKey($token), $email, now()->addMinutes($minutes));

            $url = URL::temporarySignedRoute('preview-login.consume', now()->addMinutes($minutes), ['token' => $token]);
            Notification::route('mail', $email)->notify(new PreviewLoginLink($url, $minutes));
        }

        return redirect()->route('login')->with('status', 'If that address can sign in to this preview, a link is on its way. Check your email.');
    }

    /**
     * Log in from an emailed link. Each link works once.
     */
    public function consume(Request $request, string $token): RedirectResponse
    {
        abort_unless(self::isEnabled(), 404);

        $email = Cache::pull(self::cacheKey($token));

        if (! is_string($email) || ! self::isAllowed($email)) {
            return redirect()->route('login')->withErrors(['email' => 'That sign-in link has expired or already been used. Ask for a new one.']);
        }

        $user = User::firstOrNew(['email' => $email]);
        if (! $user->exists) {
            $user->forceFill([
                'name' => Str::of($email)->before('@')->replace(['.', '_', '-'], ' ')->title()->toString(),
                'password' => Str::random(40),
                'email_verified_at' => now(),
            ])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public static function isEnabled(): bool
    {
        return (bool) config('auth.preview_login.enabled');
    }

    public static function isAllowed(string $email): bool
    {
        return in_array(Str::lower($email), array_map(Str::lower(...), config('auth.preview_login.emails', [])), true);
    }

    private static function cacheKey(string $token): string
    {
        return 'preview-login:'.hash('sha256', $token);
    }
}
