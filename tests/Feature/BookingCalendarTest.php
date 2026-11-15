<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookingCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function book(Equipment $equipment, string $start, string $end, BookingStatus $status = BookingStatus::Confirmed): Booking
    {
        $booking = Booking::factory()->status($status)->create(['start_date' => $start, 'end_date' => $end]);
        BookingItem::factory()->forEquipment($equipment)->create(['booking_id' => $booking->id]);

        return $booking;
    }

    public function testCalendarShowsThirtyDaysFromToday(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('bookings.calendar'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bookings/Calendar')
                ->has('days', 30)
                ->where('days.0', today()->toDateString())
                ->where('days.29', today()->addDays(29)->toDateString()));
    }

    public function testRowsShowBookingsInTheWindowExceptCancelled(): void
    {
        $equipment = Equipment::factory()->available()->create(['name' => 'Alpha Camera']);
        $inWindow = $this->book($equipment, today()->addDays(2)->toDateString(), today()->addDays(4)->toDateString());
        $this->book($equipment, today()->addDays(6)->toDateString(), today()->addDays(7)->toDateString(), BookingStatus::Cancelled);
        $this->book($equipment, today()->subDays(10)->toDateString(), today()->subDays(5)->toDateString(), BookingStatus::Completed);
        $this->book($equipment, today()->addDays(40)->toDateString(), today()->addDays(41)->toDateString());

        $this->actingAs(User::factory()->create())
            ->get(route('bookings.calendar'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('equipment.data.0.name', 'Alpha Camera')
                ->has('equipment.data.0.bookings', 1)
                ->where('equipment.data.0.bookings.0.id', $inWindow->id)
                ->where('equipment.data.0.bookings.0.customer', $inWindow->customer->name));
    }

    public function testRetiredEquipmentIsNotShown(): void
    {
        Equipment::factory()->available()->create();
        Equipment::factory()->maintenance()->create();
        Equipment::factory()->retired()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('bookings.calendar'))
            ->assertInertia(fn (Assert $page) => $page->where('equipment.meta.total', 2));
    }

    public function testGuestsCannotViewTheCalendar(): void
    {
        $this->get(route('bookings.calendar'))->assertRedirect(route('login'));
    }

    public function testCalendarQueryCountDoesNotGrowWithRows(): void
    {
        $actingUser = User::factory()->create();

        $first = Equipment::factory()->available()->create();
        $this->book($first, today()->toDateString(), today()->addDay()->toDateString());
        $smallCount = $this->countCalendarQueries($actingUser);

        Equipment::factory()->available()->count(5)->create()->each(
            fn (Equipment $item) => $this->book($item, today()->addDays(3)->toDateString(), today()->addDays(5)->toDateString())
        );
        $largeCount = $this->countCalendarQueries($actingUser);

        $this->assertSame($smallCount, $largeCount);
    }

    private function countCalendarQueries(User $actingUser): int
    {
        $this->actingAs($actingUser)->get(route('bookings.calendar'))->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($actingUser)->get(route('bookings.calendar'))->assertOk();

        return count(DB::getQueryLog());
    }
}
