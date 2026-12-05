<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthPasswordVisibilityTest extends TestCase
{
    public function test_login_and_registration_password_fields_have_show_hide_controls(): void
    {
        $login = $this->get('/login');
        $login->assertOk()
            ->assertSee('type="password"', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('id="password-visibility"', false);

        $registration = $this->get('/register');
        $registration->assertOk()
            ->assertSee('id="password"', false)
            ->assertSee('id="password_confirmation"', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('id="password-visibility"', false);

        $this->assertSame(2, substr_count($registration->getContent(), 'class="password-toggle"'));
    }
}
