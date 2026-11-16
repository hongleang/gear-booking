<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Enums\EquipmentStatus;
use App\Enums\InspectionCondition;
use App\Enums\InspectionType;
use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Inspection;
use App\Models\User;
use App\Services\InspectionRecorder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnBooking
{
    public function __construct(private InspectionRecorder $recorder) {}

    /**
     * Take the equipment back: inspect every item, record the actual return date, and send any
     * item returned with major damage to maintenance, with an audit entry.
     *
     * @param  array<int, array{booking_item_id: int, condition: InspectionCondition, notes: string|null, photos: array<int, UploadedFile>}>  $inspections
     *
     * @throws ValidationException
     */
    public function handle(Booking $booking, User $performer, array $inspections): Booking
    {
        return $this->recorder->cleanUpOnFailure(fn (): Booking => DB::transaction(function () use ($booking, $performer, $inspections): Booking {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== BookingStatus::CheckedOut) {
                throw ValidationException::withMessages([
                    'status' => "Only checked-out bookings can be returned. This booking is {$locked->status->value}.",
                ]);
            }

            $recorded = $this->recorder->record($locked, InspectionType::Return, $performer, $inspections);

            $recorded
                ->filter(fn (Inspection $inspection): bool => $inspection->condition === InspectionCondition::MajorDamage)
                ->each(fn (Inspection $inspection) => $this->sendToMaintenance($inspection, $locked, $performer));

            $locked->update([
                'status' => BookingStatus::Returned,
                'returned_at' => now(),
            ]);

            return $locked;
        }));
    }

    private function sendToMaintenance(Inspection $inspection, Booking $booking, User $performer): void
    {
        $equipment = Equipment::query()
            ->whereKey($inspection->bookingItem()->value('equipment_id'))
            ->lockForUpdate()
            ->firstOrFail();

        $previousStatus = $equipment->status;

        $equipment->update(['status' => EquipmentStatus::Maintenance]);

        activity('equipment')
            ->performedOn($equipment)
            ->causedBy($performer)
            ->event('sent_to_maintenance')
            ->withProperties([
                'reason' => 'major_damage_on_return',
                'booking_id' => $booking->id,
                'inspection_id' => $inspection->id,
                'previous_status' => $previousStatus->value,
                'notes' => $inspection->notes,
            ])
            ->log("{$equipment->name} sent to maintenance after a damaged return.");
    }
}
