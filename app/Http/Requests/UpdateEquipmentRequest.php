<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UpdateEquipmentRequest extends StoreEquipmentRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->equipment()) ?? false;
    }

    protected function uniqueSerialNumber(): Unique
    {
        return Rule::unique('equipment', 'serial_number')->ignore($this->equipment());
    }

    private function equipment(): Equipment
    {
        /** @var Equipment $equipment */
        $equipment = $this->route('equipment');

        return $equipment;
    }
}
