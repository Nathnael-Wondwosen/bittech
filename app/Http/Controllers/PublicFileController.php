<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves uploaded photos (storage/app/public) when the host has no public/storage link.
 *
 * Some free hosts also lose that folder on every deploy. The starting photos (site:stock-photos) are part of
 * the code, so for those the original in public/images is sent instead of a broken picture.
 */
class PublicFileController extends Controller
{
    public function __invoke(string $path): BinaryFileResponse
    {
        $disk = Storage::disk('public');

        try {
            // Hidden files (.gitignore) are not photos.
            abort_if(str_starts_with(basename($path), '.'), 404);
            $file = $disk->fileExists($path) ? $disk->path($path) : $this->bundledOriginal($path);
        } catch (PathTraversalDetected) {
            abort(404);
        }

        abort_if($file === null, 404);

        return response()->file($file, [
            'Cache-Control' => 'public, max-age=604800',
            // An uploaded SVG or HTML file must not run scripts on this site.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    /**
     * "1/conversions/prado-card.webp" → public/images/ready/prado-card.webp (a small ready-made copy), or else
     * public/images/fleet/prado.jpg, when that photo came with the code.
     */
    private function bundledOriginal(string $path): ?string
    {
        if (! preg_match('~^\d+/(?:conversions/)?([a-z0-9-]+?)(?:-(thumb|card|large))?\.(?:jpg|webp)$~', $path, $m)) {
            return null;
        }

        if (isset($m[2]) && is_file($file = public_path("images/ready/{$m[1]}-{$m[2]}.webp"))) {
            return $file;
        }

        foreach (['fleet', 'services'] as $folder) {
            if (is_file($file = public_path("images/{$folder}/{$m[1]}.jpg"))) {
                return $file;
            }
        }

        return null;
    }
}
