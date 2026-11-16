<?php

namespace App\Services;

use App\Enums\BookingStatus;

/**
 * The only place booking status rules live.
 *
 * pending → confirmed → checked_out → returned, and cancellation only from pending or confirmed.
 * Returned and cancelled bookings are final. Checking out and returning need an inspection of
 * every item, so those two moves only happen through CheckOutBooking and ReturnBooking.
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
            BookingStatus::Confirmed => [BookingStatus::CheckedOut, BookingStatus::Cancelled],
            BookingStatus::CheckedOut => [BookingStatus::Returned],
            BookingStatus::Returned, BookingStatus::Cancelled => [],
        };
    }

    public function canTransition(BookingStatus $from, BookingStatus $to): bool
    {
        return in_array($to, $this->allowedFrom($from), true);
    }

    /**
     * Whether moving into this status needs inspections, so it cannot be a plain status change.
     */
    public function requiresInspection(BookingStatus $to): bool
    {
        return in_array($to, [BookingStatus::CheckedOut, BookingStatus::Returned], true);
    }

    /**
     * Allowed moves that can be made as a plain status change, without inspections.
     *
     * @return array<int, BookingStatus>
     */
    public function manualFrom(BookingStatus $from): array
    {
        return array_values(array_filter(
            $this->allowedFrom($from),
            fn (BookingStatus $to): bool => ! $this->requiresInspection($to),
        ));
    }

    public function isFinal(BookingStatus $status): bool
    {
        return $this->allowedFrom($status) === [];
    }
}
