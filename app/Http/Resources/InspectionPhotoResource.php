<?php

namespace App\Http\Resources;

use App\Models\InspectionPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * @mixin InspectionPhoto
 */
class InspectionPhotoResource extends JsonResource
{
    /**
     * How long a photo link stays valid.
     */
    public const URL_LIFETIME_MINUTES = 10;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => URL::temporarySignedRoute(
                'inspection-photos.show',
                now()->addMinutes(self::URL_LIFETIME_MINUTES),
                ['photo' => $this->id],
            ),
        ];
    }
}
