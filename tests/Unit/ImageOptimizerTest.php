<?php

namespace Tests\Unit;

use App\Support\ImageOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageOptimizerTest extends TestCase
{
    public function test_optimize_and_store_handles_missing_gd_and_preserves_any_extension(): void
    {
        Storage::fake('public');

        $formats = [
            ['kopi.jpg', 'image/jpeg', '.jpg'],
            ['logo.png', 'image/png', '.png'],
            ['banner.avif', 'image/avif', '.avif'],
            ['vector.svg', 'image/svg+xml', '.svg'],
            ['camera.dng', 'application/octet-stream', '.dng'],
        ];

        foreach ($formats as [$filename, $mime, $expectedExt]) {
            $file = UploadedFile::fake()->create($filename, 20, $mime);
            $url = ImageOptimizer::optimizeAndStore($file, 'Test Item', 'menus');

            $this->assertStringStartsWith('/storage/menus/test-item-', $url);
            $this->assertStringEndsWith($expectedExt, $url);

            $relativePath = ltrim(str_replace('/storage/', '', $url), '/');
            Storage::disk('public')->assertExists($relativePath);
        }
    }

    public function test_optimize_and_store_auto_crops_any_aspect_ratio_to_square_when_requested(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension required for square crop dimension check.');
        }

        Storage::fake('public');

        foreach ([[1600, 900], [720, 1440]] as [$w, $h]) {
            $file = UploadedFile::fake()->image("ratio_{$w}x{$h}.jpg", $w, $h);
            $url = ImageOptimizer::optimizeAndStore($file, 'Crop Menu', 'menus', true);
            $relativePath = ltrim(str_replace('/storage/', '', $url), '/');

            Storage::disk('public')->assertExists($relativePath);

            $info = getimagesize(Storage::disk('public')->path($relativePath));
            $this->assertNotFalse($info);
            $this->assertSame($info[0], $info[1]);
            $this->assertSame(min($w, $h), $info[0]);
        }
    }
}
