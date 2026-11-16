<?php

namespace App\Http\Resources;

use App\Models\Inspection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Inspection
 */
class InspectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'condition' => $this->condition->value,
            'notes' => $this->notes,
            'performed_at' => $this->performed_at->toIso8601String(),
            'performer' => $this->whenLoaded('performer', fn (): array => [
                'id' => $this->performer->id,
                'first_name' => $this->performer->first_name,
                'last_name' => $this->performer->last_name,
            ]),
            'photos' => InspectionPhotoResource::collection($this->whenLoaded('photos')),
        ];
    }
}
