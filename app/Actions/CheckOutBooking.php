<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Enums\InspectionCondition;
use App\Enums\InspectionType;
use App\Models\Booking;
use App\Models\User;
use App\Services\InspectionRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckOutBooking
{
    public function __construct(private InspectionRecorder $recorder) {}

    /**
     * Hand the equipment to the customer: inspect every item and mark the booking checked out.
     *
     * @param  array<int, array{booking_item_id: int, condition: InspectionCondition, notes: string|null, photos: array<int, UploadedFile>}>  $inspections
     *
     * @throws ValidationException
     */
    public function handle(Booking $booking, User $performer, array $inspections): Booking
    {
        return $this->recorder->cleanUpOnFailure(fn (): Booking => DB::transaction(function () use ($booking, $performer, $inspections): Booking {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== BookingStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'status' => "Only confirmed bookings can be checked out. This booking is {$locked->status->value}.",
                ]);
            }

            if (CarbonImmutable::today()->lt($locked->start_date)) {
                throw ValidationException::withMessages([
                    'status' => 'This booking cannot be checked out before its start date ('.$locked->start_date->toDateString().').',
                ]);
            }

            $this->recorder->record($locked, InspectionType::Checkout, $performer, $inspections);

            $locked->update([
                'status' => BookingStatus::CheckedOut,
                'checked_out_at' => now(),
            ]);

            return $locked;
        }));
    }
}
