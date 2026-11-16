<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Signed-in users who hit a 403 are sent to the dashboard with this toast.
     */
    private const FORBIDDEN = 'You do not have permission to do that.';

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'customer_id' => Customer::factory()->create()->id,
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-12',
            'equipment_ids' => [Equipment::factory()->available()->create()->id],
            ...$overrides,
        ];
    }

    private function bookedBooking(Equipment $equipment, string $start, string $end, BookingStatus $status = BookingStatus::Confirmed): Booking
    {
        $booking = Booking::factory()->status($status)->create(['start_date' => $start, 'end_date' => $end]);
        BookingItem::factory()->forEquipment($equipment)->create(['booking_id' => $booking->id]);

        return $booking;
    }

    public function testStaffCanCreateABooking(): void
    {
        $equipment = Equipment::factory()->available()->create(['daily_rate_cents' => 4500]);

        $response = $this->actingAs(User::factory()->staff()->create())
            ->post(route('bookings.store'), $this->payload(['equipment_ids' => [$equipment->id]]));

        $booking = Booking::sole();

        $response->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame(4500, $booking->items()->sole()->daily_rate_cents);
    }

    public function testBookingAnUnavailableItemReturnsAValidationError(): void
    {
        $equipment = Equipment::factory()->available()->create();
        $this->bookedBooking($equipment, '2026-11-11', '2026-11-11');

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), $this->payload(['equipment_ids' => [$equipment->id]]))
            ->assertSessionHasErrors('equipment_ids');

        $this->assertSame(1, Booking::count());
    }

    public function testBookingAnItemInMaintenanceReturnsAValidationError(): void
    {
        $equipment = Equipment::factory()->maintenance()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), $this->payload(['equipment_ids' => [$equipment->id]]))
            ->assertSessionHasErrors('equipment_ids');

        $this->assertSame(0, Booking::count());
    }

    public function testEndDateMustBeOnOrAfterStartDate(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('bookings.store'), $this->payload(['start_date' => '2026-11-12', 'end_date' => '2026-11-11']))
            ->assertSessionHasErrors('end_date');

        $this->actingAs($user)
            ->post(route('bookings.store'), $this->payload(['start_date' => '2026-11-12', 'end_date' => '2026-11-12']))
            ->assertSessionHasNoErrors();
    }

    public function testEquipmentAndCustomerMustExist(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), $this->payload(['customer_id' => 999, 'equipment_ids' => [999]]))
            ->assertSessionHasErrors(['customer_id', 'equipment_ids.0']);

        $this->assertSame(0, Booking::count());
    }

    public function testCreatingABookingRequiresValidData(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), ['start_date' => '10/11/2026', 'equipment_ids' => []])
            ->assertSessionHasErrors(['customer_id', 'start_date', 'end_date', 'equipment_ids']);
    }

    public function testEquipmentIdsMustBeDistinct(): void
    {
        $equipment = Equipment::factory()->available()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), $this->payload(['equipment_ids' => [$equipment->id, $equipment->id]]))
            ->assertSessionHasErrors('equipment_ids.0');
    }

    public function testGuestsCannotCreateBookings(): void
    {
        $this->post(route('bookings.store'), $this->payload())->assertRedirect(route('login'));

        $this->assertSame(0, Booking::count());
    }

    public function testUnverifiedUsersCannotCreateBookings(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('bookings.store'), $this->payload())
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(0, Booking::count());
    }

    public function testEditingABookingIgnoresItselfInTheOverlapCheck(): void
    {
        $equipment = Equipment::factory()->available()->create();
        $booking = $this->bookedBooking($equipment, '2026-11-10', '2026-11-14');

        $this->actingAs(User::factory()->create())
            ->put(route('bookings.update', $booking), [
                'customer_id' => $booking->customer_id,
                'start_date' => '2026-11-12',
                'end_date' => '2026-11-16',
                'equipment_ids' => [$equipment->id],
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame('2026-11-16', $booking->fresh()->end_date->toDateString());
    }

    public function testEditingIntoAnotherBookingReturnsAValidationError(): void
    {
        $equipment = Equipment::factory()->available()->create();
        $booking = $this->bookedBooking($equipment, '2026-11-10', '2026-11-14');
        $this->bookedBooking($equipment, '2026-11-18', '2026-11-20');

        $this->actingAs(User::factory()->create())
            ->put(route('bookings.update', $booking), [
                'customer_id' => $booking->customer_id,
                'start_date' => '2026-11-10',
                'end_date' => '2026-11-18',
                'equipment_ids' => [$equipment->id],
            ])
            ->assertSessionHasErrors('equipment_ids');

        $this->assertSame('2026-11-14', $booking->fresh()->end_date->toDateString());
    }

    public function testCancelledBookingsCannotBeEdited(): void
    {
        $equipment = Equipment::factory()->available()->create();
        $booking = $this->bookedBooking($equipment, '2026-11-10', '2026-11-14', BookingStatus::Cancelled);

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('bookings.update', $booking), [
                'customer_id' => $booking->customer_id,
                'start_date' => '2026-11-11',
                'end_date' => '2026-11-12',
                'equipment_ids' => [$equipment->id],
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', self::FORBIDDEN);

        $this->assertSame('2026-11-10', $booking->fresh()->start_date->toDateString());
    }

    public function testGuestsCannotEditBookings(): void
    {
        $booking = Booking::factory()->create();

        $this->put(route('bookings.update', $booking), [])->assertRedirect(route('login'));
    }

    public function testStatusCanMoveForward(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Pending)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->patch(route('bookings.status.update', $booking), ['status' => BookingStatus::Confirmed->value])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function testConfirmedBookingsCanBeCancelled(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Confirmed)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->patch(route('bookings.status.update', $booking), ['status' => BookingStatus::Cancelled->value])
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function testActiveBookingsCannotBeCancelled(): void
    {
        $booking = Booking::factory()->status(BookingStatus::CheckedOut)->create();

        $this->actingAs(User::factory()->create())
            ->patch(route('bookings.status.update', $booking), ['status' => BookingStatus::Cancelled->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(BookingStatus::CheckedOut, $booking->fresh()->status);
    }

    public function testStatusMustBeAKnownValue(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs(User::factory()->create())
            ->patch(route('bookings.status.update', $booking), ['status' => 'lost'])
            ->assertSessionHasErrors('status');
    }

    public function testFinalBookingsCannotChangeStatus(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Returned)->create();

        $this->actingAs(User::factory()->owner()->create())
            ->patch(route('bookings.status.update', $booking), ['status' => BookingStatus::CheckedOut->value])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', self::FORBIDDEN);

        $this->assertSame(BookingStatus::Returned, $booking->fresh()->status);
    }

    public function testGuestsCannotChangeStatus(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Pending)->create();

        $this->patch(route('bookings.status.update', $booking), ['status' => BookingStatus::Confirmed->value])
            ->assertRedirect(route('login'));

        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }
}
