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
                ->has('urls.forgotPassword')
                ->where('urls.terms', route('legal.terms'))
                ->where('urls.privacy', route('legal.privacy')));

        $this->get('/register')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Register')
                ->has('urls.registerStore')
                ->where('urls.terms', route('legal.terms'))
                ->where('urls.privacy', route('legal.privacy')));
    }

    public function test_terms_and_privacy_pages_are_available_to_visitors(): void
    {
        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Legal/Terms'));

        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Legal/Privacy'));
    }
}
