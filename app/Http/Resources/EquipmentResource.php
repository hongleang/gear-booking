<?php

namespace App\Http\Resources;

use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Equipment
 */
class EquipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'equipment_category_id' => $this->equipment_category_id,
            'category' => new EquipmentCategoryResource($this->whenLoaded('category')),
            'name' => $this->name,
            'serial_number' => $this->serial_number,
            'daily_rate_cents' => $this->daily_rate_cents,
            'status' => $this->status->value,
            'notes' => $this->notes,
            'can' => [
                'update' => $request->user()?->can('update', $this->resource) ?? false,
                'retire' => $request->user()?->can('retire', $this->resource) ?? false,
            ],
        ];
    }
}
