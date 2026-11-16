<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case CheckedOut = 'checked_out';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    /**
     * Whether a booking in this status holds its equipment for its dates.
     */
    public function occupiesEquipment(): bool
    {
        return $this !== self::Cancelled;
    }

    /**
     * Statuses that hold equipment for their dates.
     *
     * @return array<int, self>
     */
    public static function occupying(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $status): bool => $status->occupiesEquipment(),
        ));
    }
}
