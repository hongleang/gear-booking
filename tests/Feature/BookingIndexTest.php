<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookingIndexTest extends TestCase
{
    use RefreshDatabase;

    public function testGuestsAreRedirectedToLogin(): void
    {
        $this->get(route('bookings.index'))->assertRedirect(route('login'));
    }

    public function testIndexListsBookingsWithCustomerItemsAndTotal(): void
    {
        $booking = Booking::factory()->create(['start_date' => '2026-11-10', 'end_date' => '2026-11-11']);
        BookingItem::factory()->count(2)->create(['booking_id' => $booking->id, 'daily_rate_cents' => 1000]);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bookings/Index')
                ->where('bookings.data.0.id', $booking->id)
                ->where('bookings.data.0.item_count', 2)
                ->where('bookings.data.0.total_cents', 2000 * 2)
                ->where('bookings.data.0.customer.name', $booking->customer->name)
                ->where('can.create', true));
    }

    public function testIndexIsPaginated(): void
    {
        Booking::factory()->count(12)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('bookings.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('bookings.data', 10)
                ->where('bookings.meta.total', 12));
    }

    public function testIndexCanBeFilteredByStatus(): void
    {
        $confirmed = Booking::factory()->status(BookingStatus::Confirmed)->create();
        Booking::factory()->status(BookingStatus::Cancelled)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('bookings.index', ['status' => 'confirmed']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('bookings.data', 1)
                ->where('bookings.data.0.id', $confirmed->id));
    }

    public function testDateRangeMatchesBookingsThatOverlapIt(): void
    {
        $overlapsStart = Booking::factory()->create(['start_date' => '2026-11-08', 'end_date' => '2026-11-10']);
        $inside = Booking::factory()->create(['start_date' => '2026-11-12', 'end_date' => '2026-11-12']);
        $overlapsEnd = Booking::factory()->create(['start_date' => '2026-11-15', 'end_date' => '2026-11-20']);
        Booking::factory()->create(['start_date' => '2026-11-01', 'end_date' => '2026-11-09']);
        Booking::factory()->create(['start_date' => '2026-11-16', 'end_date' => '2026-11-18']);

        $this->actingAs(User::factory()->create())
            ->get(route('bookings.index', ['from' => '2026-11-10', 'to' => '2026-11-15']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('bookings.meta.total', 3)
                ->where('bookings.data', fn ($rows) => collect($rows)->pluck('id')->sort()->values()->all()
                    === collect([$overlapsStart->id, $inside->id, $overlapsEnd->id])->sort()->values()->all()));
    }

    public function testEitherEndOfTheRangeCanBeLeftOpen(): void
    {
        Booking::factory()->create(['start_date' => '2026-11-01', 'end_date' => '2026-11-02']);
        Booking::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-02']);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('bookings.index', ['from' => '2026-11-15']))
            ->assertInertia(fn (Assert $page) => $page->where('bookings.meta.total', 1));

        $this->actingAs($user)
            ->get(route('bookings.index', ['to' => '2026-11-15']))
            ->assertInertia(fn (Assert $page) => $page->where('bookings.meta.total', 1));
    }

    public function testIndexRejectsInvalidFilters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('bookings.index', ['from' => '2026-11-15', 'to' => '2026-11-10']))
            ->assertSessionHasErrors('to');

        $this->actingAs($user)
            ->get(route('bookings.index', ['status' => 'lost']))
            ->assertSessionHasErrors('status');

        $this->actingAs($user)
            ->get(route('bookings.index', ['from' => '15/11/2026']))
            ->assertSessionHasErrors('from');
    }

    public function testIndexQueryCountDoesNotGrowWithRows(): void
    {
        $actingUser = User::factory()->create();

        Booking::factory()->count(2)->has(BookingItem::factory()->count(2), 'items')->create();
        $smallCount = $this->countIndexQueries($actingUser);

        Booking::factory()->count(6)->has(BookingItem::factory()->count(3), 'items')->create();
        $largeCount = $this->countIndexQueries($actingUser);

        $this->assertSame($smallCount, $largeCount);
    }

    /**
     * Warm the permission cache first so only the queries that depend on the number of rows are counted.
     */
    private function countIndexQueries(User $actingUser): int
    {
        $this->actingAs($actingUser)->get(route('bookings.index'))->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($actingUser)->get(route('bookings.index'))->assertOk();

        return count(DB::getQueryLog());
    }
}
