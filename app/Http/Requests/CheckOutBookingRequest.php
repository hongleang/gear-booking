<?php

namespace App\Http\Requests;

class CheckOutBookingRequest extends InspectBookingRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('checkOut', $this->booking()) ?? false;
    }
}
