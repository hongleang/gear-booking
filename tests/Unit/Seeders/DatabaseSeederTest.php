<?php

namespace Tests\Unit\Seeders;

use App\Enums\BookingStatus;
use App\Enums\EquipmentStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function testSeederCreatesTheExpectedRecords(): void
    {
        $this->assertSame(2, User::count());
        $this->assertSame(8, EquipmentCategory::count());
        $this->assertSame(40, Equipment::count());
        $this->assertSame(20, Customer::count());
        $this->assertGreaterThan(0, BookingItem::count());
    }

    public function testSeederCreatesAnOwnerAndAStaffUser(): void
    {
        $this->assertTrue(User::where('role', UserRole::Owner)->firstOrFail()->hasRole('owner'));
        $this->assertTrue(User::where('role', UserRole::Staff)->firstOrFail()->hasRole('staff'));
    }

    public function testSeederCoversEveryEquipmentStatus(): void
    {
        foreach (EquipmentStatus::cases() as $status) {
            $this->assertGreaterThan(0, Equipment::where('status', $status)->count(), $status->value);
        }
    }

    public function testSeederCreatesPastCurrentAndFutureBookings(): void
    {
        $today = today()->toDateString();

        $this->assertGreaterThan(0, Booking::where('end_date', '<', $today)->count());
        $this->assertGreaterThan(0, Booking::where('start_date', '<=', $today)->where('end_date', '>=', $today)->count());
        $this->assertGreaterThan(0, Booking::where('start_date', '>', $today)->count());
    }

    public function testBookingsOnlyUseAvailableEquipment(): void
    {
        $unavailable = BookingItem::whereHas(
            'equipment',
            fn ($query) => $query->where('status', '!=', EquipmentStatus::Available),
        )->count();

        $this->assertSame(0, $unavailable);
    }

    public function testSeededBookingsHaveNoOverlappingActiveBookingsForTheSameItem(): void
    {
        $items = BookingItem::query()
            ->with('booking')
            ->whereHas('booking', fn ($query) => $query->whereIn('status', BookingStatus::occupying()))
            ->get()
            ->groupBy('equipment_id');

        $this->assertNotEmpty($items);

        foreach ($items as $equipmentId => $equipmentItems) {
            $ranges = $equipmentItems
                ->map(fn (BookingItem $item): array => [
                    $item->booking->start_date->toDateString(),
                    $item->booking->end_date->toDateString(),
                ])
                ->sortBy(0)
                ->values();

            for ($i = 1; $i < $ranges->count(); $i++) {
                $this->assertLessThan(
                    $ranges[$i][0],
                    $ranges[$i - 1][1],
                    "Equipment {$equipmentId} has overlapping active bookings.",
                );
            }
        }
    }
}
