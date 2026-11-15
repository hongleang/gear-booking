<?php

namespace Tests\Unit\Actions;

use App\Actions\CreateBooking;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Equipment;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateBookingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, int>  $equipmentIds
     */
    private function create(array $equipmentIds, string $start = '2026-11-10', string $end = '2026-11-12'): Booking
    {
        return app(CreateBooking::class)->handle(
            Customer::factory()->create(),
            CarbonImmutable::parse($start),
            CarbonImmutable::parse($end),
            $equipmentIds,
        );
    }

    public function testItCreatesAPendingBookingWithSnapshotRates(): void
    {
        $camera = Equipment::factory()->available()->create(['daily_rate_cents' => 12500]);
        $lens = Equipment::factory()->available()->create(['daily_rate_cents' => 3000]);

        $booking = $this->create([$camera->id, $lens->id]);

        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame('2026-11-10', $booking->start_date->toDateString());
        $this->assertSame('2026-11-12', $booking->end_date->toDateString());
        $this->assertEqualsCanonicalizing(
            [[$camera->id, 12500], [$lens->id, 3000]],
            $booking->items->map(fn (BookingItem $item): array => [$item->equipment_id, $item->daily_rate_cents])->all(),
        );
    }

    public function testItRejectsEquipmentInMaintenance(): void
    {
        $equipment = Equipment::factory()->maintenance()->create();

        $this->expectException(ValidationException::class);

        $this->create([$equipment->id]);
    }

    public function testItRejectsRetiredEquipment(): void
    {
        $equipment = Equipment::factory()->retired()->create();

        $this->expectException(ValidationException::class);

        $this->create([$equipment->id]);
    }

    public function testItRejectsEquipmentThatIsAlreadyBooked(): void
    {
        $equipment = Equipment::factory()->available()->create();
        $this->create([$equipment->id], '2026-11-10', '2026-11-14');

        try {
            $this->create([$equipment->id], '2026-11-14', '2026-11-15');
            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('equipment_ids', $exception->errors());
            $this->assertStringContainsString($equipment->name, $exception->errors()['equipment_ids'][0]);
        }
    }

    public function testAFailedBookingLeavesNoPartialRows(): void
    {
        $free = Equipment::factory()->available()->create();
        $booked = Equipment::factory()->available()->create();
        $this->create([$booked->id], '2026-11-10', '2026-11-14');

        try {
            $this->create([$free->id, $booked->id], '2026-11-12', '2026-11-13');
        } catch (ValidationException) {
            // Expected.
        }

        $this->assertSame(1, Booking::count());
        $this->assertSame(0, BookingItem::where('equipment_id', $free->id)->count());
    }

    public function testItRejectsEquipmentThatNoLongerExists(): void
    {
        $this->expectException(ValidationException::class);

        $this->create([999]);
    }

    public function testCancelledBookingsDoNotBlockANewBooking(): void
    {
        $equipment = Equipment::factory()->available()->create();
        $this->create([$equipment->id])->update(['status' => BookingStatus::Cancelled]);

        $booking = $this->create([$equipment->id]);

        $this->assertSame(2, Booking::count());
        $this->assertSame(BookingStatus::Pending, $booking->status);
    }
}
