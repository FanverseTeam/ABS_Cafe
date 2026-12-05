<?php

namespace App\Rules;

use App\Support\Emoji;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Aturan validasi untuk menolak nilai input yang mengandung karakter emoji.
 */
class NoEmoji implements ValidationRule
{
    /**
     * Menjalankan aturan validasi pada atribut yang diberikan.
     *
     * @param  string  $attribute  Nama atribut yang sedang divalidasi.
     * @param  mixed  $value  Nilai input yang diperiksa.
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail  Callback kegagalan validasi.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Hanya periksa nilai bertipe string; nilai non-string dianggap tidak mengandung emoji
        if (Emoji::contains(is_string($value) ? $value : null)) {
            $fail('Emoji tidak diperbolehkan.');
        }
    }
}
