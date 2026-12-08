<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthPasswordVisibilityTest extends TestCase
{
    public function test_login_and_registration_use_inertia_pages(): void
    {
        $this->get('/login')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->has('urls.forgotPassword'));

        $this->get('/register')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Register')
                ->has('urls.registerStore'));
    }
}
