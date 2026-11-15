<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingAvailabilityEndpointTest extends TestCase
{
    use RefreshDatabase;

    private function book(Equipment $equipment, string $start, string $end, BookingStatus $status = BookingStatus::Confirmed): void
    {
        $booking = Booking::factory()->status($status)->create(['start_date' => $start, 'end_date' => $end]);
        BookingItem::factory()->forEquipment($equipment)->create(['booking_id' => $booking->id]);
    }

    /**
     * @return array<int, int>
     */
    private function availableIds(string $start, string $end): array
    {
        return $this->actingAs(User::factory()->staff()->create())
            ->getJson(route('bookings.available-equipment', ['start_date' => $start, 'end_date' => $end]))
            ->assertOk()
            ->json('data.*.id');
    }

    public function testItListsFreeEquipmentWithRatesAndCategory(): void
    {
        $equipment = Equipment::factory()->available()->create(['daily_rate_cents' => 4500]);

        $this->actingAs(User::factory()->create())
            ->getJson(route('bookings.available-equipment', ['start_date' => '2026-11-10', 'end_date' => '2026-11-12']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $equipment->id)
            ->assertJsonPath('data.0.daily_rate_cents', 4500)
            ->assertJsonPath('data.0.category.name', $equipment->category->name)
            ->assertJsonMissingPath('data.0.created_at');
    }

    public function testItExcludesEquipmentBookedOnOverlappingDates(): void
    {
        $booked = Equipment::factory()->available()->create();
        $free = Equipment::factory()->available()->create();
        $this->book($booked, '2026-11-11', '2026-11-11');

        $this->assertSame([$free->id], $this->availableIds('2026-11-10', '2026-11-12'));
    }

    public function testAdjacentBookingsDoNotExclude(): void
    {
        $equipment = Equipment::factory()->available()->create();
        $this->book($equipment, '2026-11-05', '2026-11-09');
        $this->book($equipment, '2026-11-13', '2026-11-15');

        $this->assertSame([$equipment->id], $this->availableIds('2026-11-10', '2026-11-12'));
    }

    public function testCancelledBookingsDoNotExclude(): void
    {
        $equipment = Equipment::factory()->available()->create();
        $this->book($equipment, '2026-11-10', '2026-11-12', BookingStatus::Cancelled);

        $this->assertSame([$equipment->id], $this->availableIds('2026-11-10', '2026-11-12'));
    }

    public function testItExcludesEquipmentInMaintenanceOrRetired(): void
    {
        $available = Equipment::factory()->available()->create();
        Equipment::factory()->maintenance()->create();
        Equipment::factory()->retired()->create();

        $this->assertSame([$available->id], $this->availableIds('2026-11-10', '2026-11-12'));
    }

    public function testDatesAreRequiredAndEndMustNotBeBeforeStart(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('bookings.available-equipment'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date', 'end_date']);

        $this->actingAs($user)
            ->getJson(route('bookings.available-equipment', ['start_date' => '2026-11-12', 'end_date' => '2026-11-10']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');

        $this->actingAs($user)
            ->getJson(route('bookings.available-equipment', ['start_date' => '12/11/2026', 'end_date' => '2026-11-12']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_date');
    }

    public function testGuestsCannotCheckAvailability(): void
    {
        $this->getJson(route('bookings.available-equipment', ['start_date' => '2026-11-10', 'end_date' => '2026-11-12']))
            ->assertUnauthorized();
    }

    public function testUnverifiedUsersCannotCheckAvailability(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->getJson(route('bookings.available-equipment', ['start_date' => '2026-11-10', 'end_date' => '2026-11-12']))
            ->assertForbidden();
    }
}
