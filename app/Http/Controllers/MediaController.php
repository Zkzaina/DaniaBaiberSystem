<?php

namespace App\Http\Controllers;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens a photo of the internal system. The route needs a signed-in user (FSD §7.2);
 * which roles may see which owner's photos is added by the stories that own them.
 */
class MediaController extends Controller
{
    public function __invoke(Media $media): Response
    {
        $disk = Storage::disk($media->disk());
        abort_unless($disk->exists($media->path), 404);

        return $disk->response($media->path, null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
