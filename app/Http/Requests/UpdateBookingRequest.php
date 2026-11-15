<?php

namespace App\Http\Requests;

use App\Models\Booking;

class UpdateBookingRequest extends StoreBookingRequest
{
    public function authorize(): bool
    {
        /** @var Booking $booking */
        $booking = $this->route('booking');

        return $this->user()?->can('update', $booking) ?? false;
    }
}
