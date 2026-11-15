<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'equipment_category_id' => EquipmentCategory::factory(),
            'name' => fake()->words(3, true),
            'serial_number' => strtoupper(fake()->unique()->bothify('SN-????-#####')),
            'daily_rate_cents' => fake()->numberBetween(1500, 25000),
            'status' => EquipmentStatus::Available,
            'notes' => fake()->boolean(30) ? fake()->sentence() : null,
        ];
    }

    public function available(): static
    {
        return $this->state(fn (array $attributes) => ['status' => EquipmentStatus::Available]);
    }

    public function maintenance(): static
    {
        return $this->state(fn (array $attributes) => ['status' => EquipmentStatus::Maintenance]);
    }

    public function retired(): static
    {
        return $this->state(fn (array $attributes) => ['status' => EquipmentStatus::Retired]);
    }
}
