<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\EquipmentStatus;
use App\Models\BookingItem;
use App\Models\Equipment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The overlap rule: a piece of equipment is unavailable when another booking that
 * occupies equipment (any status except cancelled) shares at least one day with the
 * requested range. Ranges are inclusive of both start and end dates, so a booking that
 * ends the day before another starts does not overlap it.
 */
class BookingAvailability
{
    public function isAvailable(
        Equipment $equipment,
        CarbonInterface $start,
        CarbonInterface $end,
        ?int $ignoreBookingId = null,
    ): bool {
        return $this->unavailableEquipmentIds([$equipment->id], $start, $end, $ignoreBookingId) === [];
    }

    /**
     * The IDs, from those given, that are already booked on any day in the range.
     *
     * @param  array<int, int>  $equipmentIds
     * @return array<int, int>
     */
    public function unavailableEquipmentIds(
        array $equipmentIds,
        CarbonInterface $start,
        CarbonInterface $end,
        ?int $ignoreBookingId = null,
    ): array {
        return BookingItem::query()
            ->whereIn('equipment_id', $equipmentIds)
            ->whereHas('booking', function (Builder $query) use ($start, $end, $ignoreBookingId): void {
                $query->whereIn('status', BookingStatus::occupying())
                    ->where('start_date', '<=', $end->toImmutable()->startOfDay())
                    ->where('end_date', '>=', $start->toImmutable()->startOfDay())
                    ->when($ignoreBookingId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreBookingId));
            })
            ->distinct()
            ->pluck('equipment_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Lock the requested equipment rows and confirm every item can be booked for the range.
     *
     * Must run inside a database transaction: the row locks are held until it commits, so a
     * concurrent request for the same equipment waits here instead of passing the same check.
     *
     * @param  array<int, int>  $equipmentIds
     * @return Collection<int, Equipment>
     *
     * @throws ValidationException
     */
    public function lockBookableEquipment(
        array $equipmentIds,
        CarbonInterface $start,
        CarbonInterface $end,
        ?int $ignoreBookingId = null,
    ): Collection {
        $equipments = Equipment::query()
            ->whereKey($equipmentIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($equipments->count() !== count(array_unique($equipmentIds))) {
            throw ValidationException::withMessages([
                'equipment_ids' => 'One or more of the selected items no longer exist.',
            ]);
        }

        $outOfService = $equipments->filter(fn (Equipment $item): bool => $item->status !== EquipmentStatus::Available);

        if ($outOfService->isNotEmpty()) {
            throw ValidationException::withMessages([
                'equipment_ids' => 'Not available for hire: '.$outOfService
                    ->map(fn (Equipment $item): string => "{$item->name} ({$item->status->value})")
                    ->join(', ').'.',
            ]);
        }

        $bookedIds = $this->unavailableEquipmentIds($equipments->modelKeys(), $start, $end, $ignoreBookingId);

        if ($bookedIds !== []) {
            throw ValidationException::withMessages([
                'equipment_ids' => 'Already booked for those dates: '.$equipments
                    ->whereIn('id', $bookedIds)
                    ->map(fn (Equipment $item): string => $item->name)
                    ->join(', ').'.',
            ]);
        }

        return $equipments;
    }
}
