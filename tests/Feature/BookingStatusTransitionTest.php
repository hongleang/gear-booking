<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: BookingStatus, 1: array<int, string>}>
     */
    public static function actionsPerStatus(): array
    {
        return [
            'pending' => [BookingStatus::Pending, ['confirmed', 'cancelled']],
            'confirmed' => [BookingStatus::Confirmed, ['active', 'cancelled']],
            'active' => [BookingStatus::Active, ['completed']],
            'completed' => [BookingStatus::Completed, []],
            'cancelled' => [BookingStatus::Cancelled, []],
        ];
    }

    /**
     * @param  array<int, string>  $expected
     */
    #[DataProvider('actionsPerStatus')]
    public function testDetailPageOffersOnlyValidTransitions(BookingStatus $status, array $expected): void
    {
        $booking = Booking::factory()->status($status)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bookings/Show')
                ->where('allowedTransitions', $expected));
    }

    public function testDetailPageShowsItemsAndTotal(): void
    {
        $booking = Booking::factory()->create(['start_date' => '2026-11-10', 'end_date' => '2026-11-12']);
        BookingItem::factory()->create(['booking_id' => $booking->id, 'daily_rate_cents' => 1000]);
        BookingItem::factory()->create(['booking_id' => $booking->id, 'daily_rate_cents' => 2500]);

        $this->actingAs(User::factory()->create())
            ->get(route('bookings.show', $booking))
            ->assertInertia(fn (Assert $page) => $page
                ->where('booking.data.days', 3)
                ->where('booking.data.total_cents', 3500 * 3)
                ->has('booking.data.items', 2)
                ->has('booking.data.items.0.equipment', fn (Assert $equipment) => $equipment->hasAll(['id', 'name', 'serial_number']))
                ->has('booking.data.customer', fn (Assert $customer) => $customer->hasAll(['id', 'name', 'email', 'phone'])));
    }

    public function testGuestsCannotViewABooking(): void
    {
        $this->get(route('bookings.show', Booking::factory()->create()))->assertRedirect(route('login'));
    }

    public function testConfirmingAPendingBooking(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Pending)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->from(route('bookings.show', $booking))
            ->patch(route('bookings.status.update', $booking), ['status' => 'confirmed'])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function testCancellingAPendingBooking(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Pending)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->patch(route('bookings.status.update', $booking), ['status' => 'cancelled'])
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function testATransitionNotOfferedIsRejected(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Pending)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->patch(route('bookings.status.update', $booking), ['status' => 'completed'])
            ->assertSessionHasErrors('status');

        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }
}
