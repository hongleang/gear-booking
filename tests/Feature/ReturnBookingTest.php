<?php

namespace Tests\Feature;

use App\Actions\CreateBooking;
use App\Enums\BookingStatus;
use App\Enums\EquipmentStatus;
use App\Enums\InspectionType;
use App\Models\Customer;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\BuildsInspections;
use Tests\TestCase;

class ReturnBookingTest extends TestCase
{
    use BuildsInspections;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(InspectionPhoto::DISK);
    }

    public function testStaffCanReturnACheckedOutBooking(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::CheckedOut);

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('bookings.return', $booking), $this->inspectionPayload($booking))
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $booking->refresh();

        $this->assertSame(BookingStatus::Returned, $booking->status);
        $this->assertNotNull($booking->returned_at);
        $this->assertTrue($booking->returned_at->isToday());
        $this->assertSame(2, Inspection::where('type', InspectionType::Return)->count());
        $this->assertSame(0, Activity::count());
    }

    public function testReturningAConfirmedBookingIsRejected(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.return', $booking), $this->inspectionPayload($booking))
            ->assertSessionHasErrors('status');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(0, Inspection::count());
        $this->assertSame([], Storage::disk(InspectionPhoto::DISK)->allFiles());
    }

    public function testReturningTwiceIsRejected(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Returned, 1);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.return', $booking), $this->inspectionPayload($booking))
            ->assertSessionHasErrors('status');
    }

    public function testReturningCannotBeDoneAsAPlainStatusChange(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::CheckedOut, 1);

        $this->actingAs(User::factory()->create())
            ->patch(route('bookings.status.update', $booking), ['status' => 'returned'])
            ->assertSessionHasErrors('status');

        $this->assertSame(BookingStatus::CheckedOut, $booking->fresh()->status);
    }

    public function testEveryItemNeedsAReturnInspection(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::CheckedOut, 2);
        $payload = $this->inspectionPayload($booking);
        $payload['inspections'][1]['booking_item_id'] = $payload['inspections'][0]['booking_item_id'];

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.return', $booking), $payload)
            ->assertSessionHasErrors('inspections.0.booking_item_id');

        $this->assertSame(BookingStatus::CheckedOut, $booking->fresh()->status);
    }

    public function testPhotosAreRequiredOnReturn(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::CheckedOut, 1);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.return', $booking), $this->inspectionPayload($booking, [0 => ['photos' => []]]))
            ->assertSessionHasErrors('inspections.0.photos');
    }

    public function testAMajorDamageReturnSendsTheEquipmentToMaintenanceWithAnAuditEntry(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::CheckedOut, 2);
        $damagedItem = $booking->items[0];
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->post(route('bookings.return', $booking), $this->inspectionPayload($booking, [
                0 => ['condition' => 'major_damage', 'notes' => 'Cracked sensor.'],
                1 => ['condition' => 'minor_damage'],
            ]))
            ->assertSessionHasNoErrors();

        $damaged = $damagedItem->equipment->fresh();
        $other = $booking->items[1]->equipment->fresh();

        $this->assertSame(EquipmentStatus::Maintenance, $damaged->status);
        $this->assertSame(EquipmentStatus::Available, $other->status);

        $activity = Activity::sole();

        $this->assertTrue($activity->subject->is($damaged));
        $this->assertTrue($activity->causer->is($staff));
        $this->assertSame('sent_to_maintenance', $activity->event);
        $this->assertSame($booking->id, $activity->properties['booking_id']);
        $this->assertSame('available', $activity->properties['previous_status']);
        $this->assertSame('Cracked sensor.', $activity->properties['notes']);
    }

    public function testDamagedEquipmentCanNoLongerBeBooked(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::CheckedOut, 1);
        $equipment = $booking->items[0]->equipment;
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('bookings.return', $booking), $this->inspectionPayload($booking, [0 => ['condition' => 'major_damage']]))
            ->assertSessionHasNoErrors();

        $future = ['start_date' => today()->addDays(10)->toDateString(), 'end_date' => today()->addDays(12)->toDateString()];

        $ids = $this->actingAs($user)
            ->getJson(route('bookings.available-equipment', $future))
            ->assertOk()
            ->json('data.*.id');

        $this->assertNotContains($equipment->id, $ids);

        $this->actingAs($user)
            ->post(route('bookings.store'), [
                'customer_id' => Customer::factory()->create()->id,
                ...$future,
                'equipment_ids' => [$equipment->id],
            ])
            ->assertSessionHasErrors('equipment_ids');

        $this->expectException(ValidationException::class);

        app(CreateBooking::class)->handle(
            Customer::factory()->create(),
            CarbonImmutable::parse($future['start_date']),
            CarbonImmutable::parse($future['end_date']),
            [$equipment->id],
        );
    }

    public function testAFailedReturnRollsBackEverything(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::CheckedOut, 2);
        $payload = $this->inspectionPayload($booking, [0 => ['condition' => 'major_damage']]);
        array_pop($payload['inspections']);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.return', $booking), $payload)
            ->assertSessionHasErrors('inspections');

        $this->assertSame(EquipmentStatus::Available, $booking->items[0]->equipment->fresh()->status);
        $this->assertSame(0, Activity::count());
        $this->assertSame(0, Inspection::count());
        $this->assertSame([], Storage::disk(InspectionPhoto::DISK)->allFiles());
    }

    public function testGuestsCannotReturn(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::CheckedOut, 1);

        $this->post(route('bookings.return', $booking), $this->inspectionPayload($booking))
            ->assertRedirect(route('login'));

        $this->assertSame(BookingStatus::CheckedOut, $booking->fresh()->status);
    }

    public function testUnverifiedUsersCannotReturn(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::CheckedOut, 1);

        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('bookings.return', $booking), $this->inspectionPayload($booking))
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(BookingStatus::CheckedOut, $booking->fresh()->status);
    }
}
