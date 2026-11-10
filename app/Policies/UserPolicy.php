<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasVerifiedEmail();
    }

    /**
     * Verified users may delete other users, but never themselves.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->hasVerifiedEmail() && ! $user->is($model);
    }
}
