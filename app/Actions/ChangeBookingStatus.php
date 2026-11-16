<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingStatusTransitions;
use Illuminate\Validation\ValidationException;

class ChangeBookingStatus
{
    public function __construct(private BookingStatusTransitions $transitions) {}

    /**
     * @throws ValidationException
     */
    public function handle(Booking $booking, BookingStatus $to): Booking
    {
        if ($this->transitions->requiresInspection($to)) {
            throw ValidationException::withMessages([
                'status' => $to === BookingStatus::CheckedOut
                    ? 'Use check out to record an inspection of every item.'
                    : 'Use return to record an inspection of every item.',
            ]);
        }

        if (! $this->transitions->canTransition($booking->status, $to)) {
            throw ValidationException::withMessages([
                'status' => "A {$booking->status->value} booking cannot be changed to {$to->value}.",
            ]);
        }

        $booking->update(['status' => $to]);

        return $booking;
    }
}
