<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Helper penyimpanan disk public tanpa ketergantungan wajib pada ekstensi PHP fileinfo (finfo).
 */
class PublicStorage
{
    /**
     * Pemetaan ekstensi file ke tipe MIME standar untuk fallback tanpa ekstensi finfo.
     *
     * @var array<string, string>
     */
    private const MIME_MAP = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'jfif' => 'image/jpeg',
        'pjpeg' => 'image/jpeg',
        'jpe' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'bmp' => 'image/bmp',
        'svg' => 'image/svg+xml',
        'heic' => 'image/heic',
        'heif' => 'image/heif',
    ];

    /**
     * Ambil root direktori disk public (kompatibel dengan Storage::fake saat testing maupun hosting tanpa fileinfo).
     */
    public static function rootPath(): string
    {
        if (class_exists(\finfo::class)) {
            return rtrim(Storage::disk('public')->path(''), '/\\');
        }

        return rtrim((string) config('filesystems.disks.public.root', storage_path('app/public')), '/\\');
    }

    /**
     * Resolve path absolut di dalam disk public.
     */
    public static function path(string $relativePath = ''): string
    {
        $clean = ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);

        return $clean === ''
            ? self::rootPath()
            : self::rootPath().DIRECTORY_SEPARATOR.$clean;
    }

    /**
     * Mengecek apakah file relatif tertentu ada di dalam disk public.
     */
    public static function exists(string $relativePath): bool
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '') {
            return false;
        }

        if (class_exists(\finfo::class)) {
            return Storage::disk('public')->exists($clean);
        }

        return is_file(self::path($clean));
    }

    /**
     * Menghapus file relatif dari disk public jika ada.
     */
    public static function delete(string $relativePath): bool
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '') {
            return false;
        }

        if (class_exists(\finfo::class)) {
            return Storage::disk('public')->delete($clean);
        }

        $fullPath = self::path($clean);

        return is_file($fullPath) ? File::delete($fullPath) : false;
    }

    /**
     * Menghasilkan URL publik penuh untuk file di dalam disk public.
     */
    public static function url(string $relativePath): string
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');

        return asset('storage/'.$clean);
    }

    /**
     * Simpan file upload langsung ke direktori target disk public tanpa melalui Flysystem finfo.
     */
    public static function storeUploadedFile(UploadedFile $file, string $directory, string $filename): string
    {
        $cleanDir = trim(str_replace('\\', '/', $directory), '/');
        $targetDir = self::path($cleanDir);

        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $destinationPath = $targetDir.DIRECTORY_SEPARATOR.$filename;
        $realPath = $file->getRealPath();

        try {
            $file->move($targetDir, $filename);
        } catch (\Throwable $e) {
            if ($realPath && is_file($realPath) && @copy($realPath, $destinationPath)) {
                @unlink($realPath);
            } else {
                throw $e;
            }
        }

        if (! is_file($destinationPath)) {
            throw new \RuntimeException(
                "Gagal menyimpan file ke storage/app/public/{$cleanDir}. Periksa izin tulis (permission) folder tersebut."
            );
        }

        return ($cleanDir !== '' ? $cleanDir.'/' : '').$filename;
    }

    /**
     * Mengembalikan tipe MIME berdasarkan ekstensi file dari peta MIME_MAP.
     */
    public static function mimeTypeForExtension(string $extension): string
    {
        $ext = strtolower(ltrim($extension, '.'));

        return self::MIME_MAP[$ext] ?? 'application/octet-stream';
    }
}
