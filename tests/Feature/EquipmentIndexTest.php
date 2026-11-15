<?php

namespace Tests\Feature;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EquipmentIndexTest extends TestCase
{
    use RefreshDatabase;

    public function testGuestsAreRedirectedToLogin(): void
    {
        $this->get(route('equipment.index'))->assertRedirect(route('login'));
    }

    public function testUnverifiedUsersAreRedirectedToVerification(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('equipment.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function testStaffCanViewPaginatedEquipmentWithCategory(): void
    {
        Equipment::factory()->count(12)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('equipment/Index')
                ->has('equipment.data', 10)
                ->where('equipment.meta.total', 12)
                ->has('equipment.data.0', fn (Assert $item) => $item
                    ->hasAll(['id', 'name', 'serial_number', 'daily_rate_cents', 'status', 'notes', 'equipment_category_id'])
                    ->has('category', fn (Assert $category) => $category->hasAll(['id', 'name']))
                    ->where('can.update', true)
                    ->where('can.retire', false)
                )
                ->has('categories.data')
                ->where('can.create', true)
            );
    }

    public function testOwnersCanRetireFromTheList(): void
    {
        Equipment::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('equipment.index'))
            ->assertInertia(fn (Assert $page) => $page->where('equipment.data.0.can.retire', true));
    }

    public function testRatesAreSentAsCents(): void
    {
        Equipment::factory()->create(['daily_rate_cents' => 4550]);

        $this->actingAs(User::factory()->create())
            ->get(route('equipment.index'))
            ->assertInertia(fn (Assert $page) => $page->where('equipment.data.0.daily_rate_cents', 4550));
    }

    public function testIndexCanBeSearchedByNameOrSerial(): void
    {
        Equipment::factory()->create(['name' => 'Cinema Camera', 'serial_number' => 'SN-AAA-1']);
        Equipment::factory()->create(['name' => 'Tripod', 'serial_number' => 'SN-ZZZ-9']);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('equipment.index', ['search' => 'cinema']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('equipment.data', 1)
                ->where('equipment.data.0.name', 'Cinema Camera'));

        $this->actingAs($user)
            ->get(route('equipment.index', ['search' => 'ZZZ']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('equipment.data', 1)
                ->where('equipment.data.0.name', 'Tripod'));
    }

    public function testSearchTreatsWildcardsAsLiteralCharacters(): void
    {
        Equipment::factory()->count(3)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('equipment.index', ['search' => '%']))
            ->assertInertia(fn (Assert $page) => $page->has('equipment.data', 0));
    }

    public function testIndexCanBeFilteredByCategory(): void
    {
        $lenses = EquipmentCategory::factory()->create(['name' => 'Lenses']);
        Equipment::factory()->for($lenses, 'category')->create(['name' => '50mm Prime']);
        Equipment::factory()->count(2)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('equipment.index', ['category_id' => $lenses->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('equipment.data', 1)
                ->where('equipment.data.0.name', '50mm Prime')
                ->where('filters.category_id', $lenses->id));
    }

    public function testRetiredEquipmentIsHiddenByDefault(): void
    {
        Equipment::factory()->available()->create();
        Equipment::factory()->maintenance()->create();
        Equipment::factory()->retired()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('equipment.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('equipment.data', 2)
                ->where('equipment.meta.total', 2));
    }

    public function testIndexCanBeFilteredByStatusIncludingRetired(): void
    {
        Equipment::factory()->available()->create();
        Equipment::factory()->retired()->create(['name' => 'Old Drone']);

        $this->actingAs(User::factory()->create())
            ->get(route('equipment.index', ['status' => EquipmentStatus::Retired->value]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('equipment.data', 1)
                ->where('equipment.data.0.name', 'Old Drone')
                ->where('equipment.data.0.can.update', false));
    }

    public function testIndexCanBeSorted(): void
    {
        Equipment::factory()->create(['daily_rate_cents' => 1000]);
        Equipment::factory()->create(['daily_rate_cents' => 9000]);

        $this->actingAs(User::factory()->create())
            ->get(route('equipment.index', ['sort' => 'daily_rate_cents', 'direction' => 'desc']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('equipment.data.0.daily_rate_cents', 9000)
                ->where('equipment.data.1.daily_rate_cents', 1000));
    }

    public function testIndexRejectsInvalidFilters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('equipment.index', ['sort' => 'notes']))
            ->assertSessionHasErrors('sort');

        $this->actingAs($user)
            ->get(route('equipment.index', ['status' => 'lost']))
            ->assertSessionHasErrors('status');

        $this->actingAs($user)
            ->get(route('equipment.index', ['category_id' => 999]))
            ->assertSessionHasErrors('category_id');

        $this->actingAs($user)
            ->get(route('equipment.index', ['per_page' => 1000]))
            ->assertSessionHasErrors('per_page');
    }

    public function testIndexQueryCountDoesNotGrowWithRows(): void
    {
        $actingUser = User::factory()->create();

        Equipment::factory()->count(2)->create();
        $smallCount = $this->countIndexQueries($actingUser);

        Equipment::factory()->count(8)->create();
        $largeCount = $this->countIndexQueries($actingUser);

        $this->assertSame($smallCount, $largeCount);
    }

    /**
     * Warm the permission cache first so only the queries that depend on the number of rows are counted.
     */
    private function countIndexQueries(User $actingUser): int
    {
        $this->actingAs($actingUser)->get(route('equipment.index'))->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($actingUser)->get(route('equipment.index'))->assertOk();

        return count(DB::getQueryLog());
    }
}
