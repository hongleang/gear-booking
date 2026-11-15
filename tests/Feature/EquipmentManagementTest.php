<?php

namespace Tests\Feature;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EquipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Signed-in users who hit a 403 are sent to the dashboard with this toast.
     */
    private const FORBIDDEN = 'You do not have permission to do that.';

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'equipment_category_id' => EquipmentCategory::factory()->create()->id,
            'name' => 'Cinema Camera',
            'serial_number' => 'SN-CAM-0001',
            'daily_rate' => '125.50',
            'status' => EquipmentStatus::Available->value,
            'notes' => 'Includes two batteries.',
            ...$overrides,
        ];
    }

    public function testCreatePageCanBeRendered(): void
    {
        EquipmentCategory::factory()->count(2)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('equipment.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('equipment/Create')
                ->has('categories.data', 2));
    }

    public function testGuestsCannotViewTheCreatePage(): void
    {
        $this->get(route('equipment.create'))->assertRedirect(route('login'));
    }

    public function testStaffCanCreateEquipmentWithTheRateStoredInCents(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('equipment.store'), $this->validPayload())
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHas('success');

        $equipment = Equipment::where('serial_number', 'SN-CAM-0001')->firstOrFail();

        $this->assertSame(12550, $equipment->daily_rate_cents);
        $this->assertSame(EquipmentStatus::Available, $equipment->status);
        $this->assertSame('Cinema Camera', $equipment->name);
    }

    public function testWholeDollarRatesAreConvertedToCents(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('equipment.store'), $this->validPayload(['daily_rate' => '45']));

        $this->assertSame(4500, Equipment::firstOrFail()->daily_rate_cents);
    }

    public function testCreatingEquipmentRequiresValidData(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('equipment.store'), [])
            ->assertSessionHasErrors(['equipment_category_id', 'name', 'serial_number', 'daily_rate', 'status']);

        $this->assertSame(0, Equipment::count());
    }

    public function testCreatingEquipmentRejectsInvalidRates(): void
    {
        $user = User::factory()->create();

        foreach (['-1', '12.345', 'abc', '100000.01'] as $rate) {
            $this->actingAs($user)
                ->post(route('equipment.store'), $this->validPayload(['daily_rate' => $rate]))
                ->assertSessionHasErrors('daily_rate');
        }

        $this->assertSame(0, Equipment::count());
    }

    public function testCreatingEquipmentRejectsUnknownCategories(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('equipment.store'), $this->validPayload(['equipment_category_id' => 999]))
            ->assertSessionHasErrors('equipment_category_id');
    }

    public function testCreatingEquipmentRejectsDuplicateSerialNumbers(): void
    {
        Equipment::factory()->create(['serial_number' => 'SN-CAM-0001']);

        $this->actingAs(User::factory()->create())
            ->post(route('equipment.store'), $this->validPayload())
            ->assertSessionHasErrors('serial_number');

        $this->assertSame(1, Equipment::count());
    }

    public function testEquipmentCannotBeCreatedAsRetired(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('equipment.store'), $this->validPayload(['status' => EquipmentStatus::Retired->value]))
            ->assertSessionHasErrors('status');
    }

    public function testGuestsCannotCreateEquipment(): void
    {
        $this->post(route('equipment.store'), $this->validPayload())
            ->assertRedirect(route('login'));

        $this->assertSame(0, Equipment::count());
    }

    public function testUnverifiedUsersCannotCreateEquipment(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('equipment.store'), $this->validPayload())
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(0, Equipment::count());
    }

    public function testEditPageShowsTheEquipment(): void
    {
        $equipment = Equipment::factory()->create(['daily_rate_cents' => 4550]);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('equipment.edit', $equipment))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('equipment/Edit')
                ->where('equipment.data.id', $equipment->id)
                ->where('equipment.data.daily_rate_cents', 4550)
                ->has('categories.data'));
    }

    public function testGuestsCannotViewTheEditPage(): void
    {
        $equipment = Equipment::factory()->create();

        $this->get(route('equipment.edit', $equipment))->assertRedirect(route('login'));
    }

    public function testRetiredEquipmentCannotBeEdited(): void
    {
        $equipment = Equipment::factory()->retired()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('equipment.edit', $equipment))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', self::FORBIDDEN);
    }

    public function testStaffCanUpdateEquipment(): void
    {
        $equipment = Equipment::factory()->create(['serial_number' => 'SN-OLD-1']);

        $this->actingAs(User::factory()->staff()->create())
            ->put(route('equipment.update', $equipment), $this->validPayload([
                'serial_number' => 'SN-OLD-1',
                'daily_rate' => '80.05',
                'status' => EquipmentStatus::Maintenance->value,
            ]))
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHas('success');

        $equipment->refresh();

        $this->assertSame(8005, $equipment->daily_rate_cents);
        $this->assertSame(EquipmentStatus::Maintenance, $equipment->status);
        $this->assertSame('SN-OLD-1', $equipment->serial_number);
    }

    public function testUpdatingEquipmentRequiresValidData(): void
    {
        $equipment = Equipment::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('equipment.update', $equipment), ['name' => ''])
            ->assertSessionHasErrors(['equipment_category_id', 'name', 'serial_number', 'daily_rate', 'status']);
    }

    public function testUpdatingEquipmentRejectsAnotherItemsSerialNumber(): void
    {
        Equipment::factory()->create(['serial_number' => 'SN-TAKEN']);
        $equipment = Equipment::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('equipment.update', $equipment), $this->validPayload(['serial_number' => 'SN-TAKEN']))
            ->assertSessionHasErrors('serial_number');
    }

    public function testStaffCannotRetireEquipmentThroughTheEditForm(): void
    {
        $equipment = Equipment::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->put(route('equipment.update', $equipment), $this->validPayload(['status' => EquipmentStatus::Retired->value]))
            ->assertSessionHasErrors('status');

        $this->assertSame(EquipmentStatus::Available, $equipment->fresh()->status);
    }

    public function testRetiredEquipmentCannotBeUpdated(): void
    {
        $equipment = Equipment::factory()->retired()->create(['name' => 'Old Drone']);

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('equipment.update', $equipment), $this->validPayload())
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', self::FORBIDDEN);

        $this->assertSame('Old Drone', $equipment->fresh()->name);
    }

    public function testGuestsCannotUpdateEquipment(): void
    {
        $equipment = Equipment::factory()->create(['name' => 'Original']);

        $this->put(route('equipment.update', $equipment), $this->validPayload())
            ->assertRedirect(route('login'));

        $this->assertSame('Original', $equipment->fresh()->name);
    }

    public function testOwnersCanRetireEquipment(): void
    {
        $equipment = Equipment::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->patch(route('equipment.retire', $equipment))
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHas('success');

        $this->assertSame(EquipmentStatus::Retired, $equipment->fresh()->status);
        $this->assertModelExists($equipment);
    }

    public function testStaffCannotRetireEquipment(): void
    {
        $equipment = Equipment::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->patch(route('equipment.retire', $equipment))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', self::FORBIDDEN);

        $this->assertSame(EquipmentStatus::Available, $equipment->fresh()->status);
    }

    public function testRetiredEquipmentCannotBeRetiredAgain(): void
    {
        $equipment = Equipment::factory()->retired()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->patch(route('equipment.retire', $equipment))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', self::FORBIDDEN);
    }

    public function testGuestsCannotRetireEquipment(): void
    {
        $equipment = Equipment::factory()->create();

        $this->patch(route('equipment.retire', $equipment))->assertRedirect(route('login'));

        $this->assertSame(EquipmentStatus::Available, $equipment->fresh()->status);
    }

    public function testEquipmentCannotBeHardDeleted(): void
    {
        $equipment = Equipment::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->delete('/equipment/'.$equipment->id)
            ->assertMethodNotAllowed();

        $this->assertModelExists($equipment);
    }
}
