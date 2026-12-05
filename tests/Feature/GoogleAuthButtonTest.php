<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class GoogleAuthButtonTest extends TestCase
{
    public function test_google_auth_buttons_render_the_logo_before_their_label(): void
    {
        $login = $this->get('/login')->assertOk();
        $loginHtml = $login->getContent();
        $this->assertLessThan(
            strpos($loginHtml, 'Lanjutkan dengan Google'),
            strpos($loginHtml, 'class="google-mark"'),
        );
        $login->assertSee(route('google.redirect'), false);

        $registration = $this->get('/register')->assertOk();
        $registrationHtml = $registration->getContent();
        $this->assertLessThan(
            strpos($registrationHtml, 'Daftar dengan Google'),
            strpos($registrationHtml, 'class="google-mark"'),
        );
        $registration->assertSee(route('google.redirect'), false);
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
}
