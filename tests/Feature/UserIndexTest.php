<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserIndexTest extends TestCase
{
    use RefreshDatabase;

    public function testGuestsAreRedirectedToLogin(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function testUnverifiedUsersAreRedirectedToVerification(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('users.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function testIndexReturnsPaginatedResourceWithoutSensitiveFields(): void
    {
        User::factory()->count(14)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Index')
                ->has('users.data', 10)
                ->has('users.links')
                ->has('users.meta')
                ->where('users.meta.total', 15)
                ->has('users.data.0', fn (Assert $user) => $user
                    ->hasAll(['id', 'first_name', 'last_name', 'email', 'mobile_phone', 'email_verified_at', 'created_at'])
                    ->missing('password')
                    ->missing('remember_token')
                )
            );
    }

    public function testIndexCanBeSearched(): void
    {
        User::factory()->create(['first_name' => 'Zebulon', 'email' => 'zeb@example.com']);
        User::factory()->count(3)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('users.index', ['search' => 'Zebulon']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.email', 'zeb@example.com')
                ->where('filters.search', 'Zebulon')
            );
    }

    public function testSearchTreatsWildcardsAsLiteralCharacters(): void
    {
        User::factory()->count(3)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('users.index', ['search' => '%']))
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 0));
    }

    public function testIndexCanBeSorted(): void
    {
        User::factory()->create(['first_name' => 'Aaron']);
        User::factory()->create(['first_name' => 'Zed']);

        $this->actingAs(User::factory()->create(['first_name' => 'Mia']))
            ->get(route('users.index', ['sort' => 'first_name', 'direction' => 'desc']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.data.0.first_name', 'Zed')
                ->where('users.data.2.first_name', 'Aaron')
            );
    }

    public function testIndexRejectsUnknownSortColumns(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('users.index', ['sort' => 'password']))
            ->assertSessionHasErrors('sort');
    }

    public function testIndexRejectsUnsupportedPageSizes(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('users.index', ['per_page' => 1000]))
            ->assertSessionHasErrors('per_page');
    }

    public function testIndexUsesDefaultFiltersWhenNoneAreGiven(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('users.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.search', '')
                ->where('filters.sort', 'first_name')
                ->where('filters.direction', 'asc')
                ->where('filters.per_page', 10)
            );
    }

    public function testIndexIgnoresEmptyAndTrimsSearchFilters(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('users.index', ['search' => '  zed  ', 'sort' => '', 'per_page' => '']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.search', 'zed')
                ->where('filters.sort', 'first_name')
                ->where('filters.per_page', 10)
            );
    }

    public function testIndexRejectsUnknownDirections(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('users.index', ['direction' => 'sideways']))
            ->assertSessionHasErrors('direction');
    }

    public function testIndexRejectsOverlongSearch(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('users.index', ['search' => str_repeat('a', 101)]))
            ->assertSessionHasErrors('search');
    }

    public function testIndexSecondPageIsReachable(): void
    {
        User::factory()->count(14)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('users.index', ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 5));
    }

    public function testIndexQueryCountDoesNotGrowWithRows(): void
    {
        $actingUser = User::factory()->create();

        User::factory()->count(2)->create();
        $smallCount = $this->countIndexQueries($actingUser);

        User::factory()->count(8)->create();
        $largeCount = $this->countIndexQueries($actingUser);

        $this->assertSame($smallCount, $largeCount);
    }

    /**
     * Creating users flushes the permission cache, so warm it first to count only
     * the queries that depend on the number of rows.
     */
    private function countIndexQueries(User $actingUser): int
    {
        $this->actingAs($actingUser)->get(route('users.index'))->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($actingUser)->get(route('users.index'))->assertOk();

        return count(DB::getQueryLog());
    }
}
