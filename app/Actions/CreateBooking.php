<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Customer;
use App\Services\BookingAvailability;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateBooking
{
    public function __construct(private readonly BookingAvailability $availability) {}

    /**
     * Create a pending booking, snapshotting each item's current daily rate.
     *
     * @param  array<int, int>  $equipmentIds
     *
     * @throws ValidationException
     * @throws \Throwable
     */
    public function handle(Customer $customer, CarbonInterface $start, CarbonInterface $end, array $equipmentIds): Booking
    {
        return DB::transaction(function () use ($customer, $start, $end, $equipmentIds): Booking {
            $equipments = $this->availability->lockBookableEquipment($equipmentIds, $start, $end);

            $booking = $customer->bookings()->forceCreate([
                'status' => BookingStatus::Pending,
                'start_date' => $start,
                'end_date' => $end,
            ]);

            $booking->items()->createMany($equipments->map(fn ($item): array => [
                'equipment_id' => $item->id,
                'daily_rate_cents' => $item->daily_rate_cents,
            ])->all());

            return $booking->load('items');
        });
    }
}
