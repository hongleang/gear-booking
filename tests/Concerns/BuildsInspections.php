<?php

namespace Tests\Concerns;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Equipment;
use Illuminate\Http\UploadedFile;

/**
 * Helpers for check-out and return tests.
 */
trait BuildsInspections
{
    /**
     * A booking running from today, with the given number of items.
     */
    protected function bookingWithItems(BookingStatus $status, int $itemCount = 2, int $startsInDays = 0): Booking
    {
        $booking = Booking::factory()->status($status)->create([
            'start_date' => today()->addDays($startsInDays),
            'end_date' => today()->addDays($startsInDays + 2),
        ]);

        Equipment::factory()->available()->count($itemCount)->create()->each(
            fn (Equipment $equipment) => BookingItem::factory()->forEquipment($equipment)->create(['booking_id' => $booking->id])
        );

        return $booking->load('items');
    }

    /**
     * One valid inspection row per item, each with one photo.
     *
     * @param  array<int, array<string, mixed>>  $overrides  keyed by row index
     * @return array{inspections: array<int, array<string, mixed>>}
     */
    protected function inspectionPayload(Booking $booking, array $overrides = []): array
    {
        $rows = $booking->items->values()->map(fn (BookingItem $item, int $index): array => [
            'booking_item_id' => $item->id,
            'condition' => 'good',
            'notes' => '',
            'photos' => [UploadedFile::fake()->image("item-{$index}.jpg", 800, 600)],
            ...($overrides[$index] ?? []),
        ])->all();

        return ['inspections' => $rows];
    }
}
