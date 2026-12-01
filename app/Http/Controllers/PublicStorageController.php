<?php

namespace App\Http\Controllers;

use App\Support\PublicStorage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menyajikan gambar dari disk "public" (storage/app/public) lewat URL /storage/...
 *
 * Di hosting (cPanel/shared hosting) symlink public/storage sering tidak ada
 * atau tidak ikut ter-upload dari file ZIP, sehingga foto menu yang sudah
 * tersimpan tetap menghasilkan 404. Route ini menjadi cadangan: jika file
 * fisik tidak ditemukan di public/storage, web server meneruskan permintaan
 * ke sini dan file dibaca langsung dari storage/app/public.
 */
class PublicStorageController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp', 'avif', 'bmp', 'svg'];

    public function show(string $path): Response
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if ($path === '' || str_contains($path, "\0") || in_array('..', explode('/', $path), true)) {
            abort(404);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            abort(404);
        }

        $fullPath = PublicStorage::path($path);
        if (! is_file($fullPath)) {
            abort(404);
        }

        return response()->file($fullPath, [
            'Content-Type' => PublicStorage::mimeTypeForExtension($extension),
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
