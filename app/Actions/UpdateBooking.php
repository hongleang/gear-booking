<?php

namespace App\Actions;

use App\Models\Booking;
use App\Models\Customer;
use App\Services\BookingAvailability;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateBooking
{
    public function __construct(private BookingAvailability $availability) {}

    /**
     * Change a booking's customer, dates and equipment. The booking does not conflict with
     * itself. Items it already had keep their snapshot rate; newly added items take today's rate.
     *
     * @param  array<int, int>  $equipmentIds
     *
     * @throws ValidationException
     */
    public function handle(
        Booking $booking,
        Customer $customer,
        CarbonInterface $start,
        CarbonInterface $end,
        array $equipmentIds,
    ): Booking {
        return DB::transaction(function () use ($booking, $customer, $start, $end, $equipmentIds): Booking {
            $equipment = $this->availability->lockBookableEquipment($equipmentIds, $start, $end, $booking->id);

            $booking->update([
                'customer_id' => $customer->id,
                'start_date' => $start,
                'end_date' => $end,
            ]);

            $existing = $booking->items()->get()->keyBy('equipment_id');

            $booking->items()->whereNotIn('equipment_id', $equipment->modelKeys())->delete();

            foreach ($equipment as $item) {
                if (! $existing->has($item->id)) {
                    $booking->items()->create([
                        'equipment_id' => $item->id,
                        'daily_rate_cents' => $item->daily_rate_cents,
                    ]);
                }
            }

            return $booking->load('items');
        });
    }
}
