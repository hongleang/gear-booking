<?php

namespace App\Http\Requests;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class AvailableEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Booking::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    public function startDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $this->string('start_date')->toString())->startOfDay();
    }

    public function endDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $this->string('end_date')->toString())->startOfDay();
    }
}
