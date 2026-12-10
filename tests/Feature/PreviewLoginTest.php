<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PreviewLoginLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PreviewLoginTest extends TestCase
{
    use RefreshDatabase;

    private const ALLOWED = 'preview-owner@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'auth.preview_login.enabled' => true,
            'auth.preview_login.emails' => [self::ALLOWED],
        ]);
        Notification::fake();
    }

    public function test_it_is_off_outside_laravel_cloud_previews_by_default(): void
    {
        $this->refreshApplication();
        Notification::fake();

        $this->assertFalse(config('auth.preview_login.enabled'));
        $this->get('/login')->assertOk()->assertDontSee('Email me a link');
        $this->post('/preview-login', ['email' => self::ALLOWED])->assertNotFound();
        Notification::assertNothingSent();
    }

    public function test_the_login_page_offers_a_link_on_previews(): void
    {
        $this->get('/login')->assertOk()->assertSee('Email me a link');
    }

    public function test_an_allowed_address_is_emailed_a_signed_link(): void
    {
        $this->post('/preview-login', ['email' => 'Preview-Owner@Example.com'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        Notification::assertSentOnDemand(PreviewLoginLink::class, function (PreviewLoginLink $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            return $notifiable->routes['mail'] === self::ALLOWED
                && str_contains($notification->url, '/preview-login/')
                && str_contains($notification->url, 'signature=');
        });
    }

    public function test_other_addresses_get_the_same_response_and_no_email(): void
    {
        $this->post('/preview-login', ['email' => 'someone-else@example.com'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_the_link_signs_in_and_creates_the_account(): void
    {
        $url = $this->requestLink();

        $this->get($url)->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $user = User::where('email', self::ALLOWED)->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse((bool) $user->is_admin);
    }

    public function test_the_link_signs_in_an_existing_account(): void
    {
        $user = User::factory()->create(['email' => self::ALLOWED]);

        $this->get($this->requestLink())->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
    }

    public function test_a_link_works_only_once(): void
    {
        $url = $this->requestLink();

        $this->get($url);
        auth()->logout();

        $this->get($url)->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_an_expired_link_is_rejected(): void
    {
        $url = $this->requestLink();

        $this->travel(16)->minutes();

        $this->get($url)->assertForbidden();
        $this->assertGuest();
    }

    public function test_a_tampered_link_is_rejected(): void
    {
        $this->requestLink();

        $this->get(route('preview-login.consume', ['token' => 'made-up']))->assertForbidden();
        $this->get(URL::temporarySignedRoute('preview-login.consume', now()->addMinutes(5), ['token' => 'made-up']))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_an_address_removed_from_the_list_can_no_longer_use_its_link(): void
    {
        $url = $this->requestLink();

        config(['auth.preview_login.emails' => []]);

        $this->get($url)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_links_stop_working_when_the_feature_is_off(): void
    {
        $url = $this->requestLink();

        config(['auth.preview_login.enabled' => false]);

        $this->get($url)->assertNotFound();
        $this->assertGuest();
    }

    public function test_asking_for_links_is_throttled(): void
    {
        foreach (range(1, 3) as $attempt) {
            $this->post('/preview-login', ['email' => self::ALLOWED])->assertRedirect();
        }

        $this->post('/preview-login', ['email' => self::ALLOWED])->assertTooManyRequests();
    }

    private function requestLink(): string
    {
        $this->post('/preview-login', ['email' => self::ALLOWED]);

        $url = null;
        Notification::assertSentOnDemand(PreviewLoginLink::class, function (PreviewLoginLink $notification) use (&$url): bool {
            $url = $notification->url;

            return true;
        });

        return $url;
    }
}
