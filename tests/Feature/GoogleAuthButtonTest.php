<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Socialite\Facades\Socialite;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class GoogleAuthButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_registration_expose_google_oauth_as_inertia_links(): void
    {
        $this->get('/login')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('urls.google', route('google.redirect')));

        $this->get('/register')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Register')
                ->where('urls.google', route('google.redirect')));
    }

    public function test_google_oauth_routes_report_missing_credentials_without_throwing(): void
    {
        Config::set('services.google.client_id', null);
        Config::set('services.google.client_secret', null);
        Config::set('services.google.redirect', null);

        foreach (['/auth/google/redirect', '/auth/google/callback'] as $path) {
            $this->get($path)
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors('google');
        }
    }

    public function test_google_redirect_starts_oauth_when_credentials_are_configured(): void
    {
        Config::set('services.google.client_id', 'test-google-client-id');
        Config::set('services.google.client_secret', 'test-google-client-secret');
        Config::set('services.google.redirect', 'http://127.0.0.1:8000/auth/google/callback');

        $response = $this->get('/auth/google/redirect')->assertRedirect();

        $this->assertStringContainsString('accounts.google.com', $response->headers->get('Location'));
        $this->assertStringContainsString('test-google-client-id', $response->headers->get('Location'));
    }

    public function test_google_registration_and_existing_account_login_set_their_ad_events(): void
    {
        Config::set('services.google.client_id', 'test-google-client-id');
        Config::set('services.google.client_secret', 'test-google-client-secret');
        Config::set('services.google.redirect', 'http://127.0.0.1:8000/auth/google/callback');

        $this->mockGoogleUser('new-google@example.test', 'google-new-user');
        $this->get('/auth/google/callback')
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('ad_tracking_event', 'registration');

        auth()->logout();
        $existingUser = User::query()->create([
            'name' => 'Existing Google User',
            'email' => 'existing-google@example.test',
            'password' => 'password-123',
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);
        $this->mockGoogleUser($existingUser->email, 'google-existing-user');

        $this->get('/auth/google/callback')
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('ad_tracking_event', 'login');
    }

    private function mockGoogleUser(string $email, string $providerId): void
    {
        $googleUser = Mockery::mock();
        $googleUser->shouldReceive('getEmail')->once()->andReturn($email);
        $googleUser->shouldReceive('getId')->twice()->andReturn($providerId);
        $googleUser->shouldReceive('getName')->andReturn('Google User');

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);
    }
}
