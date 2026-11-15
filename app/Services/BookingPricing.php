<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\CarbonInterface;

class BookingPricing
{
    /**
     * Number of hire days, counting both the start and end date (a same-day hire is one day).
     */
    public function days(CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) $start->toImmutable()->startOfDay()->diffInDays($end->toImmutable()->startOfDay()) + 1;
    }

    /**
     * Total in cents: the sum of each item's snapshot daily rate, times the number of days.
     */
    public function totalCents(Booking $booking): int
    {
        $booking->loadMissing('items');

        $dailyCents = (int) $booking->items->sum('daily_rate_cents');

        return $dailyCents * $this->days($booking->start_date, $booking->end_date);
    }
}
