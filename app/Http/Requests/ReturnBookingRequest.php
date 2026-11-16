<?php

namespace App\Http\Requests;

class ReturnBookingRequest extends InspectBookingRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('return', $this->booking()) ?? false;
    }
}
