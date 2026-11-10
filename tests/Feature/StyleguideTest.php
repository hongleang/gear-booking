<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StyleguideTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_users_can_view_the_styleguide_locally(): void
    {
        $this->app['env'] = 'local';

        $this->actingAs(User::factory()->create())
            ->get(route('styleguide'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Styleguide'));
    }

    public function test_styleguide_is_not_found_outside_the_local_environment(): void
    {
        $this->app['env'] = 'production';

        $this->actingAs(User::factory()->create())
            ->get(route('styleguide'))
            ->assertNotFound();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->app['env'] = 'local';

        $this->get(route('styleguide'))
            ->assertRedirect(route('login'));
    }

    public function test_unverified_users_cannot_view_the_styleguide(): void
    {
        $this->app['env'] = 'local';

        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('styleguide'))
            ->assertRedirect(route('verification.notice'));
    }
}
