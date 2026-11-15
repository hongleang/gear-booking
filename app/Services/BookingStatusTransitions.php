<?php

namespace App\Services;

use App\Enums\BookingStatus;

/**
 * The only place booking status rules live.
 *
 * pending → confirmed → active → completed, and cancellation only from pending or confirmed.
 * Completed and cancelled bookings are final.
 */
class BookingStatusTransitions
{
    /**
     * @return array<int, BookingStatus>
     */
    public function allowedFrom(BookingStatus $from): array
    {
        return match ($from) {
            BookingStatus::Pending => [BookingStatus::Confirmed, BookingStatus::Cancelled],
            BookingStatus::Confirmed => [BookingStatus::Active, BookingStatus::Cancelled],
            BookingStatus::Active => [BookingStatus::Completed],
            BookingStatus::Completed, BookingStatus::Cancelled => [],
        };
    }

    public function canTransition(BookingStatus $from, BookingStatus $to): bool
    {
        return in_array($to, $this->allowedFrom($from), true);
    }

    public function isFinal(BookingStatus $status): bool
    {
        return $this->allowedFrom($status) === [];
    }
}
