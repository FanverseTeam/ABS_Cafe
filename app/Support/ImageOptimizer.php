<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizer
{
    /**
     * Maximum dimension (width or height) in pixels.
     * 1600px provides ultra-crisp resolution for mobile and desktop 4K displays
     * while dramatically reducing raw multi-megabyte camera files down to ~150-300KB.
     */
    public const MAX_DIMENSION = 1600;

    /**
     * JPEG quality (88-90 provides virtually lossless visual clarity with excellent compression).
     */
    public const JPEG_QUALITY = 88;

    /**
     * Optimize and convert an uploaded file to high-quality JPG or PNG,
     * storing it in the specified public disk directory.
     *
     * @param  UploadedFile  $file  Uploaded image file
     * @param  string  $baseName  Base name for the slug (e.g., menu name)
     * @param  string  $directory  Target directory inside public disk (e.g., 'menus')
     * @return string Relative storage URL (e.g. '/storage/menus/nama-menu-1234.jpg')
     */
    public static function optimizeAndStore(UploadedFile $file, string $baseName = 'menu', string $directory = 'menus'): string
    {
        // 1. Convert HEIC/HEIF if applicable
        if (HeicConverter::isHeic($file)) {
            $file = HeicConverter::convertUploadedFile($file);
        }

        $realPath = $file->getRealPath();
        $slug = Str::slug($baseName) ?: 'item';
        $randomSuffix = time().'-'.Str::random(6);

        // 2. If SVG, keep as is
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $mime = strtolower((string) ($file->getClientMimeType() ?: ''));
        if (! $mime && file_exists($realPath)) {
            $mime = strtolower((string) @mime_content_type($realPath));
        }
        if ($ext === 'svg' || str_contains($mime, 'svg')) {
            $filename = "{$slug}-{$randomSuffix}.svg";
            $path = $file->storeAs($directory, $filename, 'public');

            return '/storage/'.$path;
        }

        // 3. Attempt GD loading (only if GD extension is available)
        $sourceImage = (extension_loaded('gd') && function_exists('imagecreatetruecolor'))
            ? self::createGdImage($realPath, $ext, $mime)
            : false;

        $cleanExt = preg_replace('/[^a-z0-9]/', '', $ext);
        if (! $cleanExt) {
            $cleanExt = strtolower((string) ($file->guessExtension() ?: 'jpg'));
        }

        if (! $sourceImage) {
            // Fallback: If GD is unavailable or cannot decode this format, store directly with original extension
            Log::info("ImageOptimizer: GD unavailable or could not decode {$file->getClientOriginalName()}, storing as fallback.");
            $filename = "{$slug}-{$randomSuffix}.{$cleanExt}";
            $path = $file->storeAs($directory, $filename, 'public');

            return '/storage/'.$path;
        }

        try {
            // 4. Correct EXIF orientation for photos taken on mobile cameras
            $sourceImage = self::correctExifOrientation($sourceImage, $realPath);

            $origWidth = imagesx($sourceImage);
            $origHeight = imagesy($sourceImage);

            // 5. Calculate scaled dimensions (if larger than MAX_DIMENSION)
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
                0, 0, 0, 0,
                $newWidth,
                $newHeight,
                $origWidth,
                $origHeight
            );

            // 7. Save as JPG or PNG
            $targetExt = $hasTransparency ? 'png' : 'jpg';
            $filename = "{$slug}-{$randomSuffix}.{$targetExt}";

            $relativeStoragePath = "{$directory}/{$filename}";
            $fullStoragePath = Storage::disk('public')->path($relativeStoragePath);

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

            return '/storage/'.$relativeStoragePath;
        } catch (\Throwable $e) {
            Log::warning('ImageOptimizer error: '.$e->getMessage().'. Storing original file.');
            $filename = "{$slug}-{$randomSuffix}.{$cleanExt}";
            $path = $file->storeAs($directory, $filename, 'public');

            return '/storage/'.$path;
        }
    }

    /**
     * Create a GD image resource from file path.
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
     * Correct EXIF orientation for JPEG/TIFF images from mobile phones.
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
     * Check if an image resource has transparency or should be saved as PNG.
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
