<?php

namespace Tests\Unit\Actions;

use App\Actions\CreateBooking;
use App\Actions\UpdateBooking;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Equipment;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UpdateBookingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, int>  $equipmentIds
     */
    private function createBooking(array $equipmentIds, string $start, string $end): Booking
    {
        return app(CreateBooking::class)->handle(
            Customer::factory()->create(),
            CarbonImmutable::parse($start),
            CarbonImmutable::parse($end),
            $equipmentIds,
        );
    }

    /**
     * @param  array<int, int>  $equipmentIds
     */
    private function update(Booking $booking, array $equipmentIds, string $start, string $end): Booking
    {
        return app(UpdateBooking::class)->handle(
            $booking,
            $booking->customer,
            CarbonImmutable::parse($start),
            CarbonImmutable::parse($end),
            $equipmentIds,
        );
    }

    public function testEditingABookingIgnoresItselfInTheOverlapCheck(): void
    {
        $equipment = Equipment::factory()->available()->create();
        $booking = $this->createBooking([$equipment->id], '2026-11-10', '2026-11-14');

        $updated = $this->update($booking, [$equipment->id], '2026-11-12', '2026-11-16');

        $this->assertSame('2026-11-12', $updated->start_date->toDateString());
        $this->assertSame('2026-11-16', $updated->end_date->toDateString());
    }

    public function testEditingIntoAnotherBookingsDatesIsRejected(): void
    {
        $equipment = Equipment::factory()->available()->create();
        $booking = $this->createBooking([$equipment->id], '2026-11-10', '2026-11-14');
        $this->createBooking([$equipment->id], '2026-11-20', '2026-11-22');

        try {
            $this->update($booking, [$equipment->id], '2026-11-12', '2026-11-20');
            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('equipment_ids', $exception->errors());
        }

        $this->assertSame('2026-11-14', $booking->fresh()->end_date->toDateString());
    }

    public function testExistingItemsKeepTheirSnapshotRateAndNewItemsTakeTodaysRate(): void
    {
        $camera = Equipment::factory()->available()->create(['daily_rate_cents' => 5000]);
        $lens = Equipment::factory()->available()->create(['daily_rate_cents' => 2000]);
        $booking = $this->createBooking([$camera->id], '2026-11-10', '2026-11-12');

        $camera->update(['daily_rate_cents' => 9000]);

        $updated = $this->update($booking, [$camera->id, $lens->id], '2026-11-10', '2026-11-12');
        $rates = $updated->items->pluck('daily_rate_cents', 'equipment_id');

        $this->assertSame(5000, $rates[$camera->id]);
        $this->assertSame(2000, $rates[$lens->id]);
    }

    public function testRemovedItemsAreDropped(): void
    {
        $camera = Equipment::factory()->available()->create();
        $lens = Equipment::factory()->available()->create();
        $booking = $this->createBooking([$camera->id, $lens->id], '2026-11-10', '2026-11-12');

        $updated = $this->update($booking, [$lens->id], '2026-11-10', '2026-11-12');

        $this->assertSame([$lens->id], $updated->items->pluck('equipment_id')->all());
    }

    public function testEditingRejectsEquipmentInMaintenance(): void
    {
        $camera = Equipment::factory()->available()->create();
        $booking = $this->createBooking([$camera->id], '2026-11-10', '2026-11-12');
        $camera->update(['status' => 'maintenance']);

        $this->expectException(ValidationException::class);

        $this->update($booking, [$camera->id], '2026-11-10', '2026-11-12');
    }
}
