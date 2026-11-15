<?php

namespace App\Http\Resources;

use App\Models\BookingItem;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One calendar row: an equipment item and the bookings that hold it in the window.
 *
 * @mixin Equipment
 */
class EquipmentCalendarResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'serial_number' => $this->serial_number,
            'status' => $this->status->value,
            'category' => $this->category->name,
            'bookings' => $this->bookingItems
                ->map(fn (BookingItem $item): array => [
                    'id' => $item->booking->id,
                    'status' => $item->booking->status->value,
                    'start_date' => $item->booking->start_date->toDateString(),
                    'end_date' => $item->booking->end_date->toDateString(),
                    'customer' => $item->booking->customer->name,
                ])
                ->sortBy('start_date')
                ->values()
                ->all(),
        ];
    }
}
