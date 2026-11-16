<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\InspectionPhoto;
use App\Models\User;

class InspectionPhotoPolicy
{
    public function view(User $user, InspectionPhoto $photo): bool
    {
        return $user->hasVerifiedEmail()
            && in_array($user->role, [UserRole::Owner, UserRole::Staff], true);
    }
}
