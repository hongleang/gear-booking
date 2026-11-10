<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class StyleguidePolicy
{
    /**
     * The styleguide is a developer tool, only available in the local environment.
     */
    public function view(User $user): Response
    {
        return app()->environment('local')
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
