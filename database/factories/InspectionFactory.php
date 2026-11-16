<?php

namespace Database\Factories;

use App\Enums\InspectionCondition;
use App\Enums\InspectionType;
use App\Models\BookingItem;
use App\Models\Inspection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inspection>
 */
class InspectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_item_id' => BookingItem::factory(),
            'type' => InspectionType::Checkout,
            'condition' => InspectionCondition::Good,
            'notes' => null,
            'performed_by' => User::factory(),
            'performed_at' => now(),
        ];
    }

    public function return(): static
    {
        return $this->state(fn (array $attributes) => ['type' => InspectionType::Return]);
    }
}
