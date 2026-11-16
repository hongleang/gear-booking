<?php

namespace App\Http\Controllers;

use App\Models\InspectionPhoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InspectionPhotoController extends Controller
{
    /**
     * Stream a photo from the private disk. The route is signed and expires, and also requires
     * a signed-in user, so a leaked link is useless once it expires or without a session.
     */
    public function show(InspectionPhoto $photo): StreamedResponse
    {
        Gate::authorize('view', $photo);

        $disk = Storage::disk(InspectionPhoto::DISK);

        abort_unless($disk->exists($photo->path), 404);

        return $disk->response($photo->path, null, [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
