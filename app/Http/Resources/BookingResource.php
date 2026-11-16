<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Services\BookingPricing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $pricing = app(BookingPricing::class);

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'days' => $pricing->days($this->start_date, $this->end_date),
            'deposit_cents' => $this->deposit_cents,
            'notes' => $this->notes,
            'checked_out_at' => $this->checked_out_at?->toIso8601String(),
            'returned_at' => $this->returned_at?->toIso8601String(),
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'item_count' => $this->whenLoaded('items', fn (): int => $this->items->count()),
            'total_cents' => $this->whenLoaded('items', fn (): int => $pricing->totalCents($this->resource)),
            'items' => BookingItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
