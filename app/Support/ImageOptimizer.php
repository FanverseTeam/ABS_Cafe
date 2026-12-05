<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Utilitas untuk mengoptimalkan, mengubah ukuran, memotong (crop), dan menyimpan
 * gambar unggahan ke disk public dengan konversi otomatis ke JPG/PNG.
 */
class ImageOptimizer
{
    /**
     * Dimensi maksimum (lebar atau tinggi) dalam piksel (1600px untuk ketajaman optimal dan ukuran ringkas).
     */
    public const MAX_DIMENSION = 1600;

    /**
     * Kualitas kompresi JPEG (88 memberikan kejernihan visual tinggi dengan ukuran file hemat).
     */
    public const JPEG_QUALITY = 88;

    /**
     * Optimalkan dan konversi file gambar unggahan ke JPG atau PNG berkualitas tinggi,
     * lalu simpan ke direktori target pada disk public.
     *
     * @param  UploadedFile  $file  File gambar yang diunggah
     * @param  string  $baseName  Nama dasar untuk pembentukan slug (mis. nama menu)
     * @param  string  $directory  Direktori tujuan di dalam disk public (mis. 'menus')
     * @param  bool  $squareCrop  Potong otomatis ke rasio 1:1 dari bagian tengah
     * @return string URL relatif penyimpanan (mis. '/storage/menus/nama-menu-1234.jpg')
     */
    public static function optimizeAndStore(
        UploadedFile $file,
        string $baseName = 'menu',
        string $directory = 'menus',
        bool $squareCrop = false,
    ): string {
        // 1. Convert HEIC/HEIF if applicable
        if (HeicConverter::isHeic($file)) {
            try {
                $file = HeicConverter::convertUploadedFile($file);
            } catch (\Throwable $e) {
                Log::warning('ImageOptimizer: konversi HEIC gagal: '.$e->getMessage());
            }
        }

        $realPath = $file->getRealPath();
        $slug = Str::slug($baseName) ?: 'item';
        $randomSuffix = time().'-'.Str::random(6);

        // 2. If SVG, keep as is
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $mime = strtolower((string) ($file->getClientMimeType() ?: ''));
        if (! $mime && $realPath && file_exists($realPath)) {
            $mime = self::detectMimeWithoutFinfo($realPath, $ext);
        }
        if ($ext === 'svg' || str_contains($mime, 'svg')) {
            return self::storeOriginal($file, $directory, "{$slug}-{$randomSuffix}.svg");
        }

        // 3. Attempt GD loading (only if GD extension is available)
        $sourceImage = (extension_loaded('gd') && function_exists('imagecreatetruecolor') && self::hasEnoughMemory($realPath))
            ? self::createGdImage($realPath, $ext, $mime)
            : false;

        $cleanExt = preg_replace('/[^a-z0-9]/', '', $ext);
        if (! $cleanExt) {
            $cleanExt = self::detectExtensionSafely($file, $realPath);
        }

        if (! $sourceImage) {
            // Fallback: If GD is unavailable or cannot decode this format, store directly with original extension
            Log::info("ImageOptimizer: GD unavailable or could not decode {$file->getClientOriginalName()}, storing as fallback.");

            return self::storeOriginal($file, $directory, "{$slug}-{$randomSuffix}.{$cleanExt}");
        }

        try {
            // 4. Correct EXIF orientation for photos taken on mobile cameras
            $sourceImage = self::correctExifOrientation($sourceImage, $realPath);

            $origWidth = imagesx($sourceImage);
            $origHeight = imagesy($sourceImage);

            // 5. Calculate source crop & scaled dimensions (auto 1:1 center crop when requested)
            if ($squareCrop) {
                $srcSide = min($origWidth, $origHeight);
                $srcX = (int) floor(($origWidth - $srcSide) / 2);
                $srcY = (int) floor(($origHeight - $srcSide) / 2);
                $srcWidth = $srcSide;
                $srcHeight = $srcSide;
                $newWidth = min($srcSide, self::MAX_DIMENSION);
                $newHeight = $newWidth;
            } else {
                $srcX = 0;
                $srcY = 0;
                $srcWidth = $origWidth;
                $srcHeight = $origHeight;
                $newWidth = $origWidth;
                $newHeight = $origHeight;

                if ($origWidth > self::MAX_DIMENSION || $origHeight > self::MAX_DIMENSION) {
                    if ($origWidth >= $origHeight) {
                        $newWidth = self::MAX_DIMENSION;
                        $newHeight = (int) round(($origHeight / $origWidth) * self::MAX_DIMENSION);
                    } else {
                        $newHeight = self::MAX_DIMENSION;
                        $newWidth = (int) round(($origWidth / $origHeight) * self::MAX_DIMENSION);
                    }
                }
            }

            // 6. Check if image has transparency (PNG, transparent WebP, or GIF)
            $hasTransparency = self::hasTransparency($sourceImage, $ext, $mime);

            // Create canvas
            $targetImage = imagecreatetruecolor($newWidth, $newHeight);

            if ($hasTransparency) {
                // Preserve transparency for PNG
                imagealphablending($targetImage, false);
                imagesavealpha($targetImage, true);
                $transparent = imagecolorallocatealpha($targetImage, 0, 0, 0, 127);
                imagefill($targetImage, 0, 0, $transparent);
            } else {
                // White background for JPEG conversion
                $white = imagecolorallocate($targetImage, 255, 255, 255);
                imagefill($targetImage, 0, 0, $white);
            }

            // Resample with bicubic quality
            imagecopyresampled(
                $targetImage,
                $sourceImage,
                0, 0, $srcX, $srcY,
                $newWidth,
                $newHeight,
                $srcWidth,
                $srcHeight
            );

            // 7. Save as JPG or PNG
            $targetExt = $hasTransparency ? 'png' : 'jpg';
            $filename = "{$slug}-{$randomSuffix}.{$targetExt}";

            $relativeStoragePath = "{$directory}/{$filename}";
            $fullStoragePath = PublicStorage::path($relativeStoragePath);

            // Ensure destination directory exists
            $dir = dirname($fullStoragePath);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            if ($hasTransparency) {
                // PNG compression (level 7: good compression with no quality loss)
                imagepng($targetImage, $fullStoragePath, 7);
            } else {
                // JPEG compression (quality 88: pristine visual quality)
                imagejpeg($targetImage, $fullStoragePath, self::JPEG_QUALITY);
            }

            unset($targetImage, $sourceImage);

            if (! is_file($fullStoragePath) || filesize($fullStoragePath) === 0) {
                throw new \RuntimeException("File hasil optimasi tidak tertulis: {$fullStoragePath}");
            }

            return '/storage/'.$relativeStoragePath;
        } catch (\Throwable $e) {
            Log::warning('ImageOptimizer error: '.$e->getMessage().'. Storing original file.');

            return self::storeOriginal($file, $directory, "{$slug}-{$randomSuffix}.{$cleanExt}");
        }
    }

    /**
     * Simpan file apa adanya ke disk public dan kembalikan URL relatifnya.
     * Melempar exception jika penyimpanan gagal (mis. folder tidak bisa ditulis),
     * supaya tidak pernah tersimpan path rusak '/storage/' di database.
     */
    protected static function storeOriginal(UploadedFile $file, string $directory, string $filename): string
    {
        $path = PublicStorage::storeUploadedFile($file, $directory, $filename);

        return '/storage/'.$path;
    }

    /**
     * Deteksi tipe MIME file gambar tanpa ketergantungan wajib pada ekstensi finfo.
     */
    protected static function detectMimeWithoutFinfo(string $path, string $ext = ''): string
    {
        if (function_exists('mime_content_type') && class_exists(\finfo::class)) {
            $detected = @mime_content_type($path);
            if (is_string($detected) && $detected !== '') {
                return strtolower($detected);
            }
        }

        $info = @getimagesize($path);
        if (is_array($info) && ! empty($info['mime'])) {
            return strtolower((string) $info['mime']);
        }

        return $ext !== '' ? PublicStorage::mimeTypeForExtension($ext) : '';
    }

    /**
     * Deteksi ekstensi file gambar secara aman melalui getimagesize atau tebakan finfo.
     */
    protected static function detectExtensionSafely(UploadedFile $file, ?string $realPath): string
    {
        if ($realPath && is_file($realPath)) {
            $info = @getimagesize($realPath);
            if (is_array($info) && ! empty($info[2]) && function_exists('image_type_to_extension')) {
                $fromImage = ltrim((string) @image_type_to_extension((int) $info[2], false), '.');
                if ($fromImage !== '') {
                    return $fromImage === 'jpeg' ? 'jpg' : strtolower($fromImage);
                }
            }
        }

        if (class_exists(\finfo::class)) {
            $guessed = strtolower((string) ($file->guessExtension() ?: ''));
            if ($guessed !== '') {
                return $guessed;
            }
        }

        return 'jpg';
    }

    /**
     * Potong file gambar raster yang sudah tersimpan menjadi rasio 1:1 dari tengah secara langsung (in-place).
     */
    public static function cropSquareFileInPlace(string $filePath): void
    {
        if (! is_file($filePath) || ! extension_loaded('gd') || ! function_exists('imagecreatetruecolor')) {
            return;
        }

        if (! self::hasEnoughMemory($filePath)) {
            return;
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext === 'svg') {
            return;
        }

        $mime = self::detectMimeWithoutFinfo($filePath, $ext);
        $source = self::createGdImage($filePath, $ext, $mime);
        if (! $source) {
            return;
        }

        try {
            $source = self::correctExifOrientation($source, $filePath);
            $origWidth = imagesx($source);
            $origHeight = imagesy($source);
            $srcSide = min($origWidth, $origHeight);
            $targetSide = min($srcSide, self::MAX_DIMENSION);

            if ($origWidth === $origHeight && $origWidth <= self::MAX_DIMENSION) {
                unset($source);

                return;
            }

            $srcX = (int) floor(($origWidth - $srcSide) / 2);
            $srcY = (int) floor(($origHeight - $srcSide) / 2);
            $hasTransparency = self::hasTransparency($source, $ext, $mime);

            $target = imagecreatetruecolor($targetSide, $targetSide);
            if ($hasTransparency) {
                imagealphablending($target, false);
                imagesavealpha($target, true);
                $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
                imagefill($target, 0, 0, $transparent);
            } else {
                $white = imagecolorallocate($target, 255, 255, 255);
                imagefill($target, 0, 0, $white);
            }

            imagecopyresampled($target, $source, 0, 0, $srcX, $srcY, $targetSide, $targetSide, $srcSide, $srcSide);

            if ($ext === 'png' && function_exists('imagepng')) {
                imagepng($target, $filePath, 7);
            } elseif ($ext === 'webp' && function_exists('imagewebp')) {
                imagewebp($target, $filePath, self::JPEG_QUALITY);
            } elseif (function_exists('imagejpeg')) {
                imagejpeg($target, $filePath, self::JPEG_QUALITY);
            }

            unset($target, $source);
        } catch (\Throwable $e) {
            Log::warning('ImageOptimizer cropSquareFileInPlace gagal: '.$e->getMessage());
        }
    }

    /**
     * Pastikan memori PHP cukup untuk mendekode foto lewat GD.
     * Foto kamera beresolusi sangat besar bisa menghabiskan memori (fatal error 500
     * yang tidak bisa ditangkap try/catch). Jika memori tidak cukup, foto disimpan apa adanya.
     */
    protected static function hasEnoughMemory(?string $path): bool
    {
        if (! $path || ! is_file($path)) {
            return false;
        }

        $info = @getimagesize($path);
        if (! $info || empty($info[0]) || empty($info[1])) {
            // Format tidak dikenali getimagesize (mis. AVIF/HEIC) - biarkan loader GD yang memutuskan.
            return true;
        }

        // Perkiraan kebutuhan: sumber (RGBA) + kanvas tujuan + ruang kerja.
        $needed = (int) ($info[0] * $info[1] * 4 * 2.2) + 16 * 1024 * 1024;

        $limit = self::memoryLimitBytes();
        if ($limit === -1) {
            return true;
        }

        if ($needed > $limit - memory_get_usage(true)) {
            @ini_set('memory_limit', '1024M');
            $limit = self::memoryLimitBytes();
            if ($limit === -1) {
                return true;
            }
        }

        return $needed <= $limit - memory_get_usage(true);
    }

    /**
     * Konversi nilai memory_limit PHP (mis. '128M', '1G') menjadi satuan byte.
     */
    protected static function memoryLimitBytes(): int
    {
        $raw = trim((string) ini_get('memory_limit'));
        if ($raw === '' || $raw === '-1') {
            return -1;
        }

        $value = (int) $raw;
        $unit = strtolower(substr($raw, -1));

        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => $value,
        };
    }

    /**
     * Buat resource gambar GD dari path file sesuai format atau melalui imagecreatefromstring.
     */
    protected static function createGdImage(?string $path, string $ext, string $mime): mixed
    {
        if (! $path || ! file_exists($path) || ! extension_loaded('gd')) {
            return false;
        }

        // Try direct specialized loaders first
        if (($ext === 'webp' || str_contains($mime, 'webp')) && function_exists('imagecreatefromwebp')) {
            $img = @imagecreatefromwebp($path);
            if ($img) {
                return $img;
            }
        }

        if (($ext === 'avif' || str_contains($mime, 'avif')) && function_exists('imagecreatefromavif')) {
            $img = @imagecreatefromavif($path);
            if ($img) {
                return $img;
            }
        }

        if (($ext === 'bmp' || str_contains($mime, 'bmp')) && function_exists('imagecreatefrombmp')) {
            $img = @imagecreatefrombmp($path);
            if ($img) {
                return $img;
            }
        }

        if (($ext === 'png' || str_contains($mime, 'png')) && function_exists('imagecreatefrompng')) {
            $img = @imagecreatefrompng($path);
            if ($img) {
                return $img;
            }
        }

        if (($ext === 'gif' || str_contains($mime, 'gif')) && function_exists('imagecreatefromgif')) {
            $img = @imagecreatefromgif($path);
            if ($img) {
                return $img;
            }
        }

        if (in_array($ext, ['jpg', 'jpeg', 'jfif', 'pjpeg', 'jpe'], true) && function_exists('imagecreatefromjpeg')) {
            $img = @imagecreatefromjpeg($path);
            if ($img) {
                return $img;
            }
        }

        // Generic fallback using imagecreatefromstring
        if (function_exists('imagecreatefromstring')) {
            $data = @file_get_contents($path);
            if ($data) {
                $img = @imagecreatefromstring($data);
                if ($img) {
                    return $img;
                }
            }
        }

        return false;
    }

    /**
     * Perbaiki orientasi EXIF pada foto JPEG/TIFF yang diambil dari kamera ponsel.
     */
    protected static function correctExifOrientation(mixed $image, ?string $path): mixed
    {
        if (! $path || ! function_exists('exif_read_data') || ! function_exists('imagerotate')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        if (empty($exif['Orientation'])) {
            return $image;
        }

        return match ((int) $exif['Orientation']) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }

    /**
     * Mengecek apakah resource gambar memiliki transparansi sehingga perlu disimpan sebagai PNG.
     */
    protected static function hasTransparency(mixed $image, string $ext, string $mime): bool
    {
        if (in_array($ext, ['png', 'gif'], true) || str_contains($mime, 'png') || str_contains($mime, 'gif')) {
            // Check if transparent color index is defined
            if (imagecolortransparent($image) >= 0) {
                return true;
            }

            // Sample corners and center for alpha channel
            $width = imagesx($image);
            $height = imagesy($image);

            $samplePoints = [
                [0, 0],
                [$width - 1, 0],
                [0, $height - 1],
                [$width - 1, $height - 1],
                [(int) ($width / 2), (int) ($height / 2)],
            ];

            foreach ($samplePoints as [$x, $y]) {
                if ($x >= 0 && $x < $width && $y >= 0 && $y < $height) {
                    $rgba = imagecolorat($image, $x, $y);
                    $alpha = ($rgba & 0x7F000000) >> 24;
                    if ($alpha > 0) {
                        return true;
                    }
                }
            }

            // If it's a PNG, preserve PNG to be safe
            if ($ext === 'png' || str_contains($mime, 'png')) {
                return true;
            }
        }

        return false;
    }
}
