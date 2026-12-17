<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves admin-uploaded PUBLIC images (logo, banner, destination / gallery / staff photos) straight from
 * storage/app/public, so no "php artisan storage:link" symlink is needed. That symlink is what breaks on
 * shared hosting and on XAMPP sub-folders; this route works the same locally and live.
 * Private identity documents live elsewhere (storage/app/private) and are never reachable from here.
 */
class MediaController extends Controller
{
    private const TYPES = [
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp',
    ];

    public function __invoke(Request $request, string $path): BinaryFileResponse
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(isset(self::TYPES[$ext]), 404);                         // images only (no svg/html/php)

        $root = realpath(storage_path('app/public'));
        $file = $root ? realpath($root.DIRECTORY_SEPARATOR.$path) : false;
        // stay inside storage/app/public (blocks ../ tricks and symlink escapes)
        abort_unless($file && is_file($file) && str_starts_with($file, $root.DIRECTORY_SEPARATOR), 404);

        return response()->file($file, [
            'Content-Type' => self::TYPES[$ext],
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
