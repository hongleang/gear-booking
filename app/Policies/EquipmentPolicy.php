<?php

namespace App\Policies;

use App\Enums\EquipmentStatus;
use App\Enums\UserRole;
use App\Models\Equipment;
use App\Models\User;

class EquipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaffOrOwner($user);
    }

    public function view(User $user, Equipment $equipment): bool
    {
        return $this->isStaffOrOwner($user);
    }

    public function create(User $user): bool
    {
        return $this->isStaffOrOwner($user);
    }

    /**
     * Retired equipment is read-only.
     */
    public function update(User $user, Equipment $equipment): bool
    {
        return $this->isStaffOrOwner($user) && $equipment->status !== EquipmentStatus::Retired;
    }

    /**
     * Only owners can retire equipment, and only once.
     */
    public function retire(User $user, Equipment $equipment): bool
    {
        return $user->hasVerifiedEmail()
            && $user->role === UserRole::Owner
            && $equipment->status !== EquipmentStatus::Retired;
    }

    private function isStaffOrOwner(User $user): bool
    {
        return $user->hasVerifiedEmail()
            && in_array($user->role, [UserRole::Owner, UserRole::Staff], true);
    }
}
