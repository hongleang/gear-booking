<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StyleguideController extends Controller
{
    public function __invoke(): Response
    {
        Gate::authorize('view', self::class);

        return Inertia::render('Styleguide');
    }
}
