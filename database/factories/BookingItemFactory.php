<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingItem>
 */
class BookingItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'equipment_id' => Equipment::factory(),
            'daily_rate_cents' => fake()->numberBetween(1500, 25000),
        ];
    }

    /**
     * Snapshot the rate from the given equipment item.
     */
    public function forEquipment(Equipment $equipment): static
    {
        return $this->state(fn (array $attributes) => [
            'equipment_id' => $equipment->id,
            'daily_rate_cents' => $equipment->daily_rate_cents,
        ]);
    }
}
