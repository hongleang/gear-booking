<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function testMissingPagesRedirectSignedInUsersToTheDashboardWithAToast(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('users.show', 999999))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'The page you requested could not be found.');
    }

    public function testTheErrorMessageIsSharedAsFlashData(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['error' => 'Nope.'])
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('flash.error', 'Nope.'));
    }

    public function testInertiaMutationsRedirectWithSeeOtherStatus(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete(route('users.destroy', $user), headers: ['X-Inertia' => 'true'])
            ->assertStatus(303)
            ->assertRedirect(route('dashboard'));
    }

    public function testServerErrorsRedirectToTheDashboardWhenDebugIsOff(): void
    {
        config(['app.debug' => false]);
        Route::middleware(['web', 'auth'])->get('/__boom', fn () => throw new RuntimeException('boom'));

        $this->actingAs(User::factory()->create())
            ->get('/__boom')
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Something went wrong. Please try again.');
    }

    public function testGuestsStillGetTheLoginRedirect(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function testValidationErrorsAreNotTurnedIntoToasts(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('users.store'), [])
            ->assertSessionHasErrors('first_name')
            ->assertSessionMissing('error');
    }

    public function testFailuresOnTheDashboardDoNotRedirectInALoop(): void
    {
        config(['app.debug' => false]);
        Route::middleware(['web', 'auth'])->get('/dashboard-fail', fn () => throw new RuntimeException('boom'))->name('dashboard');

        $this->actingAs(User::factory()->create())
            ->get('/dashboard-fail')
            ->assertStatus(500);
    }
}
