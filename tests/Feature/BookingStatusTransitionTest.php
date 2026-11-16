<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Plain status buttons, plus whether the check-out and return screens are offered. Checking
     * out and returning need inspections, so they are never plain status changes.
     *
     * @return array<string, array{0: BookingStatus, 1: array<int, string>, 2: bool, 3: bool}>
     */
    public static function actionsPerStatus(): array
    {
        return [
            'pending' => [BookingStatus::Pending, ['confirmed', 'cancelled'], false, false],
            'confirmed' => [BookingStatus::Confirmed, ['cancelled'], true, false],
            'checked_out' => [BookingStatus::CheckedOut, [], false, true],
            'returned' => [BookingStatus::Returned, [], false, false],
            'cancelled' => [BookingStatus::Cancelled, [], false, false],
        ];
    }

    /**
     * @param  array<int, string>  $expected
     */
    #[DataProvider('actionsPerStatus')]
    public function testDetailPageOffersOnlyValidTransitions(BookingStatus $status, array $expected, bool $canCheckOut, bool $canReturn): void
    {
        $booking = Booking::factory()->status($status)->create(['start_date' => today()->subDay(), 'end_date' => today()->addDay()]);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bookings/Show')
                ->where('allowedTransitions', $expected)
                ->where('can.checkOut', $canCheckOut)
                ->where('can.return', $canReturn));
    }

    public function testCheckOutIsNotOfferedBeforeTheStartDate(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Confirmed)->create([
            'start_date' => today()->addDays(3),
            'end_date' => today()->addDays(5),
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('bookings.show', $booking))
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.checkOut', false)
                ->where('checkOutOpensOn', today()->addDays(3)->toDateString()));
    }

    public function testCheckingOutCannotBeDoneAsAPlainStatusChange(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Confirmed)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->patch(route('bookings.status.update', $booking), ['status' => 'checked_out'])
            ->assertSessionHasErrors('status');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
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
            ->patch(route('bookings.status.update', $booking), ['status' => 'returned'])
            ->assertSessionHasErrors('status');

        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function testDetailPageQueryCountDoesNotGrowWithItemsInspectionsOrPhotos(): void
    {
        $user = User::factory()->create();

        $small = $this->bookingWithInspectedItems(1, 1);
        $large = $this->bookingWithInspectedItems(4, 3);

        $this->assertSame($this->countShowQueries($user, $small), $this->countShowQueries($user, $large));
    }

    private function bookingWithInspectedItems(int $items, int $photosPerInspection): Booking
    {
        $booking = Booking::factory()->status(BookingStatus::Returned)->create();

        BookingItem::factory()->count($items)->create(['booking_id' => $booking->id])->each(function (BookingItem $item) use ($photosPerInspection): void {
            foreach (['checkout', 'return'] as $type) {
                InspectionPhoto::factory()
                    ->count($photosPerInspection)
                    ->for(Inspection::factory()->create(['booking_item_id' => $item->id, 'type' => $type]))
                    ->create();
            }
        });

        return $booking;
    }

    /**
     * Warm the permission cache first so only the queries that depend on the booking are counted.
     */
    private function countShowQueries(User $user, Booking $booking): int
    {
        $this->actingAs($user)->get(route('bookings.show', $booking))->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->get(route('bookings.show', $booking))->assertOk();

        return count(DB::getQueryLog());
    }
}
