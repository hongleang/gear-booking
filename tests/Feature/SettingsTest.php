<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function testPreferencesPageCanBeRendered(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('settings.preferences'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/Preferences'));
    }

    public function testGuestsAreRedirectedToLogin(): void
    {
        $this->get(route('settings.preferences'))->assertRedirect(route('login'));
    }

    public function testUnverifiedUsersAreRedirectedToVerification(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('settings.preferences'))
            ->assertRedirect(route('verification.notice'));
    }
}
