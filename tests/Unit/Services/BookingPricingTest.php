<?php

namespace Tests\Unit\Services;

use App\Actions\CreateBooking;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Equipment;
use App\Services\BookingPricing;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingPricingTest extends TestCase
{
    use RefreshDatabase;

    private BookingPricing $pricing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pricing = new BookingPricing;
    }

    public function testDaysCountBothTheStartAndEndDate(): void
    {
        $this->assertSame(1, $this->pricing->days(CarbonImmutable::parse('2026-11-10'), CarbonImmutable::parse('2026-11-10')));
        $this->assertSame(2, $this->pricing->days(CarbonImmutable::parse('2026-11-10'), CarbonImmutable::parse('2026-11-11')));
        $this->assertSame(5, $this->pricing->days(CarbonImmutable::parse('2026-11-10'), CarbonImmutable::parse('2026-11-14')));
    }

    public function testDaysSpanMonthBoundaries(): void
    {
        $this->assertSame(3, $this->pricing->days(CarbonImmutable::parse('2026-11-30'), CarbonImmutable::parse('2026-12-02')));
    }

    public function testTotalIsTheSumOfItemRatesTimesDays(): void
    {
        $booking = Booking::factory()->create(['start_date' => '2026-11-10', 'end_date' => '2026-11-12']);
        BookingItem::factory()->create(['booking_id' => $booking->id, 'daily_rate_cents' => 1000]);
        BookingItem::factory()->create(['booking_id' => $booking->id, 'daily_rate_cents' => 2550]);

        $this->assertSame((1000 + 2550) * 3, $this->pricing->totalCents($booking));
    }

    public function testSameDayBookingIsChargedForOneDay(): void
    {
        $booking = Booking::factory()->create(['start_date' => '2026-11-10', 'end_date' => '2026-11-10']);
        BookingItem::factory()->create(['booking_id' => $booking->id, 'daily_rate_cents' => 4500]);

        $this->assertSame(4500, $this->pricing->totalCents($booking));
    }

    public function testALaterRateChangeDoesNotAlterAnExistingBooking(): void
    {
        $equipment = Equipment::factory()->available()->create(['daily_rate_cents' => 5000]);
        $customer = Customer::factory()->create();

        $booking = app(CreateBooking::class)->handle(
            $customer,
            CarbonImmutable::parse('2026-11-10'),
            CarbonImmutable::parse('2026-11-11'),
            [$equipment->id],
        );

        $equipment->update(['daily_rate_cents' => 9000]);

        $this->assertSame(5000 * 2, $this->pricing->totalCents($booking->fresh()));

        $later = app(CreateBooking::class)->handle(
            $customer,
            CarbonImmutable::parse('2026-12-01'),
            CarbonImmutable::parse('2026-12-02'),
            [$equipment->id],
        );

        $this->assertSame(9000 * 2, $this->pricing->totalCents($later->fresh()));
    }
}
