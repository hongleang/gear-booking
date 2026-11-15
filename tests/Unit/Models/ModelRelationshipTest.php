<?php

namespace Tests\Unit\Models;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function testCategoryHasManyEquipment(): void
    {
        $category = EquipmentCategory::factory()->create();
        $equipment = Equipment::factory()->for($category, 'category')->create();

        $this->assertTrue($category->equipment->contains($equipment));
        $this->assertTrue($equipment->category->is($category));
    }

    public function testCustomerHasManyBookings(): void
    {
        $customer = Customer::factory()->create();
        $booking = Booking::factory()->for($customer)->create();

        $this->assertTrue($customer->bookings->contains($booking));
        $this->assertTrue($booking->customer->is($customer));
    }

    public function testBookingHasManyItemsAndEquipment(): void
    {
        $booking = Booking::factory()->create();
        $equipment = Equipment::factory()->create();
        $item = BookingItem::factory()->forEquipment($equipment)->create(['booking_id' => $booking->id]);

        $this->assertTrue($booking->items->contains($item));
        $this->assertTrue($item->booking->is($booking));
        $this->assertTrue($item->equipment->is($equipment));
        $this->assertTrue($booking->equipment->contains($equipment));
        $this->assertTrue($equipment->bookingItems->contains($item));
    }
}
