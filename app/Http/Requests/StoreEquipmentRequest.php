<?php

namespace App\Http\Requests;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreEquipmentRequest extends FormRequest
{
    /**
     * The highest daily rate accepted, in dollars.
     */
    public const MAX_DAILY_RATE = 100000;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Equipment::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'equipment_category_id' => ['required', 'integer', Rule::exists('equipment_categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'serial_number' => ['required', 'string', 'max:100', $this->uniqueSerialNumber()],
            'daily_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:'.self::MAX_DAILY_RATE],
            'status' => ['required', Rule::enum(EquipmentStatus::class)->except([EquipmentStatus::Retired])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * The validated input as model attributes, with the dollar rate converted to cents.
     *
     * @return array{equipment_category_id: int, name: string, serial_number: string, daily_rate_cents: int, status: string, notes: string|null}
     */
    public function equipmentAttributes(): array
    {
        return [
            'equipment_category_id' => $this->integer('equipment_category_id'),
            'name' => $this->string('name')->toString(),
            'serial_number' => $this->string('serial_number')->trim()->toString(),
            'daily_rate_cents' => (int) round($this->float('daily_rate') * 100),
            'status' => $this->string('status')->toString(),
            'notes' => $this->filled('notes') ? $this->string('notes')->toString() : null,
        ];
    }

    protected function uniqueSerialNumber(): Unique
    {
        return Rule::unique('equipment', 'serial_number');
    }
}
