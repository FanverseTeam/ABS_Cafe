<?php

namespace App\Support;

/**
 * Utilitas untuk mendeteksi dan membersihkan karakter emoji dari string input.
 */
final class Emoji
{
    /**
     * Pola regex rentang Unicode untuk piktograf, emotikon, bendera, keycap, warna kulit,
     * pemilih variasi, dan zero-width joiner pada urutan emoji.
     */
    public const PATTERN = '/[\x{1F000}-\x{1FAFF}\x{1F1E6}-\x{1F1FF}\x{1F3FB}-\x{1F3FF}\x{2600}-\x{27BF}\x{2300}-\x{23FF}\x{25A0}-\x{25FF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{20E3}\x{3030}\x{303D}\x{3297}\x{3299}]/u';

    /**
     * Mengecek apakah string mengandung karakter emoji.
     */
    public static function contains(?string $value): bool
    {
        return is_string($value) && preg_match(self::PATTERN, $value) === 1;
    }

    /**
     * Menghapus semua karakter emoji dari string serta merapikan spasi berlebih.
     */
    public static function strip(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $cleaned = preg_replace(self::PATTERN, '', $value) ?? $value;
        $cleaned = preg_replace('/[ \t]{2,}/u', ' ', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s+([,.!?;:])/u', '$1', $cleaned) ?? $cleaned;

        return trim($cleaned);
    }
}
