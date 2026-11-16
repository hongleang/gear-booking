<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = CarbonImmutable::today()->addDays(fake()->numberBetween(1, 60));

        return [
            'customer_id' => Customer::factory(),
            'status' => BookingStatus::Pending,
            'start_date' => $start,
            'end_date' => $start->addDays(fake()->numberBetween(0, 6)),
            'deposit_cents' => fake()->numberBetween(0, 50000),
            'notes' => fake()->boolean(30) ? fake()->sentence() : null,
        ];
    }

    public function status(BookingStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }

    /**
     * A booking that has already ended.
     */
    public function past(): static
    {
        return $this->state(function (array $attributes): array {
            $end = CarbonImmutable::today()->subDays(fake()->numberBetween(2, 90));

            return [
                'status' => BookingStatus::Returned,
                'start_date' => $end->subDays(fake()->numberBetween(0, 6)),
                'end_date' => $end,
            ];
        });
    }

    /**
     * A booking that spans today.
     */
    public function current(): static
    {
        return $this->state(function (array $attributes): array {
            $today = CarbonImmutable::today();

            return [
                'status' => BookingStatus::CheckedOut,
                'start_date' => $today->subDays(fake()->numberBetween(0, 3)),
                'end_date' => $today->addDays(fake()->numberBetween(0, 4)),
            ];
        });
    }

    /**
     * A booking that starts after today.
     */
    public function future(): static
    {
        return $this->state(function (array $attributes): array {
            $start = CarbonImmutable::today()->addDays(fake()->numberBetween(1, 60));

            return [
                'status' => fake()->randomElement([BookingStatus::Pending, BookingStatus::Confirmed]),
                'start_date' => $start,
                'end_date' => $start->addDays(fake()->numberBetween(0, 6)),
            ];
        });
    }
}
