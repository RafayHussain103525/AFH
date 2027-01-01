<?php

namespace App\Features\Media\Controllers;

use App\Features\Media\Models\Media;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    /** Serve one generated variant from the media library. */
    public function show(string $slug, string $file): BinaryFileResponse
    {
        if (! preg_match('/^[a-z0-9-]{1,64}$/', $slug) || ! preg_match('/^[a-z0-9]{1,6}\.webp$/', $file)) {
            abort(404);
        }
        $variant = substr($file, 0, -5);
        if (! preg_match('/^(\d{1,5}|orig)$/', $variant)) {
            abort(404);
        }

        $media = Media::forSlug($slug);
        if (! $media) {
            abort(404);
        }
        $path = $media->filePath($variant);
        if (! $path || ! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=604800, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
