<?php

namespace App\Http\Resources;

use App\Models\BookingItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BookingItem
 */
class BookingItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'equipment_id' => $this->equipment_id,
            'daily_rate_cents' => $this->daily_rate_cents,
            'equipment' => $this->whenLoaded('equipment', fn (): array => [
                'id' => $this->equipment->id,
                'name' => $this->equipment->name,
                'serial_number' => $this->equipment->serial_number,
            ]),
            'inspections' => InspectionResource::collection($this->whenLoaded('inspections')),
        ];
    }
}
