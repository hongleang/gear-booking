<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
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
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'equipment_ids' => ['required', 'array', 'min:1'],
            'equipment_ids.*' => ['integer', 'distinct', Rule::exists('equipment', 'id')],
        ];
    }

    public function customer(): ?Customer
    {
        return once(/**
         * @return mixed
         */ callback: fn () => Customer::find($this->integer('customer_id')));
    }

    public function startDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $this->string('start_date')->toString())->startOfDay();
    }

    public function endDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $this->string('end_date')->toString())->startOfDay();
    }

    /**
     * @return array<int, int>
     */
    public function equipmentIds(): array
    {
        return array_values(array_map('intval', (array) $this->input('equipment_ids', [])));
    }
}
