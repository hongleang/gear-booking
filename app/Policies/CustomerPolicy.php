<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaffOrOwner($user);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->isStaffOrOwner($user);
    }

    private function isStaffOrOwner(User $user): bool
    {
        return $user->hasVerifiedEmail()
            && in_array($user->role, [UserRole::Owner, UserRole::Staff], true);
    }
}
