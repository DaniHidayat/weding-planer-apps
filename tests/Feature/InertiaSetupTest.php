<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaSetupTest extends TestCase
{
    public function test_inertia_renders_a_vue_page_with_shared_props(): void
    {
        Route::middleware('web')->get('/_test-inertia', fn () => Inertia::render('Test', [
            'pesan' => 'Halo',
        ]));

        $this->withoutVite()
            ->get('/_test-inertia')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Test')
                ->where('pesan', 'Halo')
                ->where('auth.user', null)
                ->where('flash.status', null)
            );
    }
}
