<?php

namespace App\Http\Controllers;

use App\Actions\ChangeBookingStatus;
use App\Actions\CreateBooking;
use App\Actions\UpdateBooking;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Http\Requests\UpdateBookingStatusRequest;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, CreateBooking $createBooking): RedirectResponse
    {
        $createBooking->handle(
            $request->customer(),
            $request->startDate(),
            $request->endDate(),
            $request->equipmentIds(),
        );

        return back()->with('success', 'Booking created.');
    }

    public function update(UpdateBookingRequest $request, Booking $booking, UpdateBooking $updateBooking): RedirectResponse
    {
        $updateBooking->handle(
            $booking,
            $request->customer(),
            $request->startDate(),
            $request->endDate(),
            $request->equipmentIds(),
        );

        return back()->with('success', 'Booking updated.');
    }

    public function updateStatus(
        UpdateBookingStatusRequest $request,
        Booking $booking,
        ChangeBookingStatus $changeBookingStatus,
    ): RedirectResponse {
        $changeBookingStatus->handle($booking, $request->status());

        return back()->with('success', 'Booking status updated.');
    }
}
