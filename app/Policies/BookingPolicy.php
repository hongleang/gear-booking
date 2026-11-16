<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingStatusTransitions;

class BookingPolicy
{
    public function __construct(private BookingStatusTransitions $transitions) {}

    public function viewAny(User $user): bool
    {
        return $this->isStaffOrOwner($user);
    }

    public function view(User $user, Booking $booking): bool
    {
        return $this->isStaffOrOwner($user);
    }

    public function create(User $user): bool
    {
        return $this->isStaffOrOwner($user);
    }

    /**
     * Completed and cancelled bookings are final and can no longer be edited.
     */
    public function update(User $user, Booking $booking): bool
    {
        return $this->isStaffOrOwner($user) && ! $this->transitions->isFinal($booking->status);
    }

    public function changeStatus(User $user, Booking $booking): bool
    {
        return $this->isStaffOrOwner($user) && ! $this->transitions->isFinal($booking->status);
    }

    public function checkOut(User $user, Booking $booking): bool
    {
        return $this->isStaffOrOwner($user);
    }

    public function return(User $user, Booking $booking): bool
    {
        return $this->isStaffOrOwner($user);
    }

    private function isStaffOrOwner(User $user): bool
    {
        return $user->hasVerifiedEmail()
            && in_array($user->role, [UserRole::Owner, UserRole::Staff], true);
    }
}
