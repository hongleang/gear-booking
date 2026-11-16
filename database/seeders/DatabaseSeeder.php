<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\EquipmentStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\User;
use Database\Factories\BookingFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DatabaseSeeder extends Seeder
{
    /**
     * Category names mapped to example equipment names.
     *
     * @var array<string, array<int, string>>
     */
    private const CATALOGUE = [
        'Cameras' => ['Cinema Camera Body', 'Mirrorless Camera', 'DSLR Body', 'Action Camera', 'Compact Camcorder'],
        'Lenses' => ['24-70mm f/2.8', '70-200mm f/2.8', '50mm f/1.4', '16-35mm f/4', '85mm f/1.8'],
        'Lighting' => ['LED Panel 1x1', 'Fresnel Tungsten 650W', 'Softbox Kit', 'RGB Tube Light', 'Ring Light'],
        'Audio' => ['Shotgun Microphone', 'Wireless Lav Kit', 'Handheld Recorder', 'Boom Pole', 'Mixer Recorder'],
        'Tripods & Support' => ['Fluid Head Tripod', 'Carbon Monopod', 'Shoulder Rig', 'Slider 80cm', 'Gimbal Stabiliser'],
        'Drones' => ['Mini Drone', 'Pro Drone', 'Drone Battery Pack', 'ND Filter Set', 'Landing Pad'],
        'Monitors' => ['7in Field Monitor', '5in On-Camera Monitor', 'Wireless Video Kit', 'Waveform Monitor', 'Director Monitor'],
        'Grip' => ['C-Stand', 'Sandbag Set', 'Flag Kit', 'Apple Box Set', 'Dolly Track'],
    ];

    private const CUSTOMER_COUNT = 20;

    /**
     * Seed the application's database.
     *
     * Active (non-cancelled) bookings never share an equipment item on
     * overlapping dates: each item's booked ranges are tracked as bookings are
     * generated, and a booking only takes items that are free for its dates.
     */
    public function run(): void
    {
        fake()->seed(20261110);

        $this->call(RoleSeeder::class);

        $this->seedUsers();

        $equipment = $this->seedEquipment();
        $customers = Customer::factory()->count(self::CUSTOMER_COUNT)->create();

        $this->seedBookings($customers, $equipment);
    }

    private function seedUsers(): void
    {
        User::factory()->owner()->create([
            'first_name' => 'Olivia',
            'last_name' => 'Owner',
            'email' => 'owner@example.com',
        ]);

        User::factory()->staff()->create([
            'first_name' => 'Sam',
            'last_name' => 'Staff',
            'email' => 'staff@example.com',
        ]);
    }

    /**
     * @return Collection<int, Equipment>
     */
    private function seedEquipment(): Collection
    {
        $equipment = collect();

        foreach (self::CATALOGUE as $categoryName => $names) {
            $category = EquipmentCategory::factory()->create(['name' => $categoryName]);

            foreach ($names as $name) {
                $equipment->push(Equipment::factory()->for($category, 'category')->create([
                    'name' => $name,
                    'status' => EquipmentStatus::Available,
                ]));
            }
        }

        // Take a few items out of circulation so every status is represented.
        $equipment->slice(0, 2)->each(fn (Equipment $item) => $item->update(['status' => EquipmentStatus::Maintenance]));
        $equipment->slice(2, 2)->each(fn (Equipment $item) => $item->update(['status' => EquipmentStatus::Retired]));

        return $equipment;
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, Equipment>  $equipment
     */
    private function seedBookings(Collection $customers, Collection $equipment): void
    {
        $bookable = $equipment
            ->filter(fn (Equipment $item): bool => $item->status === EquipmentStatus::Available)
            ->values();

        /** @var array<int, array<int, array{0: string, 1: string}>> $booked */
        $booked = [];

        $plan = [
            ['past', BookingStatus::Returned, 10],
            ['past', BookingStatus::Cancelled, 2],
            ['current', BookingStatus::CheckedOut, 6],
            ['future', BookingStatus::Confirmed, 8],
            ['future', BookingStatus::Pending, 5],
            ['future', BookingStatus::Cancelled, 1],
        ];

        foreach ($plan as [$timeframe, $status, $count]) {
            for ($i = 0; $i < $count; $i++) {
                $attributes = $this->factoryFor($timeframe)
                    ->status($status)
                    ->raw(['customer_id' => $customers->random()->id]);

                $start = $attributes['start_date']->toDateString();
                $end = $attributes['end_date']->toDateString();

                $items = $bookable
                    ->shuffle()
                    ->filter(fn (Equipment $item): bool => ! $status->occupiesEquipment()
                        || ! $this->overlaps($booked[$item->id] ?? [], $start, $end))
                    ->take(fake()->numberBetween(1, 4));

                if ($items->isEmpty()) {
                    continue;
                }

                $booking = Booking::create([
                    'customer_id' => $attributes['customer_id'],
                    'status' => $status,
                    'start_date' => $start,
                    'end_date' => $end,
                    'deposit_cents' => $attributes['deposit_cents'],
                    'notes' => $attributes['notes'],
                ]);

                foreach ($items as $item) {
                    BookingItem::factory()->forEquipment($item)->create(['booking_id' => $booking->id]);

                    if ($status->occupiesEquipment()) {
                        $booked[$item->id][] = [$start, $end];
                    }
                }
            }
        }
    }

    private function factoryFor(string $timeframe): BookingFactory
    {
        return match ($timeframe) {
            'past' => Booking::factory()->past(),
            'current' => Booking::factory()->current(),
            default => Booking::factory()->future(),
        };
    }

    /**
     * Whether any existing range intersects the given one (inclusive of both ends).
     *
     * @param  array<int, array{0: string, 1: string}>  $ranges
     */
    private function overlaps(array $ranges, string $start, string $end): bool
    {
        foreach ($ranges as [$existingStart, $existingEnd]) {
            if ($existingStart <= $end && $start <= $existingEnd) {
                return true;
            }
        }

        return false;
    }
}
