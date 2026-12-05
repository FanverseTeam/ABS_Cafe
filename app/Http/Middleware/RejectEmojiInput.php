<?php

namespace App\Http\Middleware;

use App\Support\Emoji;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware validasi masukan untuk menolak karakter emoji pada area admin.
 *
 * Memeriksa seluruh payload pada metode HTTP non-safe (POST, PUT, PATCH, DELETE)
 * secara rekursif agar tidak ada teks mengandung emoji yang tersimpan ke basis data.
 */
class RejectEmojiInput
{
    /**
     * Menolak karakter emoji pada setiap input string yang dikirim ke area admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Hanya periksa metode yang mengubah data (abaikan GET, HEAD, OPTIONS)
        if (! $request->isMethodSafe()) {
            foreach ($request->all() as $field => $value) {
                if ($this->containsEmoji($value)) {
                    throw ValidationException::withMessages([
                        $field => 'Emoji tidak diperbolehkan.',
                    ]);
                }
            }
        }

        return $next($request);
    }

    /**
     * Memeriksa secara rekursif apakah nilai (string atau array bersarang) mengandung emoji.
     */
    private function containsEmoji(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->containsEmoji($item)) {
                    return true;
                }
            }

            return false;
        }

        return is_string($value) && Emoji::contains($value);
    }
}
