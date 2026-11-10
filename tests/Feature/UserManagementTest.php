<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function validPayload(): array
    {
        return [
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'mobile_phone' => '+44 20 7946 0000',
            'email' => 'ada@example.com',
        ];
    }

    public function testCreatePageCanBeRendered(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('users.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('users/Create'));
    }

    public function testUserCanBeCreatedAndReceivesAResetLink(): void
    {
        Notification::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('users.store'), $this->validPayload())
            ->assertRedirect();

        $user = User::where('email', 'ada@example.com')->firstOrFail();

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertNotEmpty($user->password);
    }

    public function testCreatingAUserRequiresValidData(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('users.store'), ['email' => 'not-an-email'])
            ->assertSessionHasErrors(['first_name', 'last_name', 'email']);
    }

    public function testCreatingAUserRejectsDuplicateEmails(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->actingAs(User::factory()->create())
            ->post(route('users.store'), $this->validPayload())
            ->assertSessionHasErrors('email');
    }

    public function testGuestsCannotCreateUsers(): void
    {
        $this->post(route('users.store'), $this->validPayload())
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('users', ['email' => 'ada@example.com']);
    }

    public function testUnverifiedUsersCannotCreateUsers(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('users.store'), $this->validPayload())
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseMissing('users', ['email' => 'ada@example.com']);
    }

    public function testShowPageRendersTheUserResource(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('users.show', $user))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Show')
                ->where('user.data.id', $user->id)
                ->missing('user.data.password')
            );
    }

    public function testEditPageCanBeRendered(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('users.edit', $user))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('users/Edit'));
    }

    public function testUserCanBeUpdated(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('users.update', $user), $this->validPayload())
            ->assertRedirect(route('users.show', $user));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'first_name' => 'Ada', 'email' => 'ada@example.com']);
    }

    public function testUserCanBeUpdatedKeepingTheirOwnEmail(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);

        $this->actingAs(User::factory()->create())
            ->put(route('users.update', $user), $this->validPayload())
            ->assertSessionHasNoErrors();
    }

    public function testUpdatingAUserRejectsAnotherUsersEmail(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);
        $user = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('users.update', $user), $this->validPayload())
            ->assertSessionHasErrors('email');
    }

    public function testGuestsCannotUpdateUsers(): void
    {
        $user = User::factory()->create();

        $this->put(route('users.update', $user), $this->validPayload())
            ->assertRedirect(route('login'));
    }

    public function testUserCanBeDeleted(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'));

        $this->assertModelMissing($user);
    }

    public function testUsersCannotDeleteThemselves(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete(route('users.destroy', $user))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'You do not have permission to do that.');

        $this->assertModelExists($user);
    }

    public function testGuestsCannotDeleteUsers(): void
    {
        $user = User::factory()->create();

        $this->delete(route('users.destroy', $user))->assertRedirect(route('login'));

        $this->assertModelExists($user);
    }
}
