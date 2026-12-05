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

    public function test_optimize_and_store_crops_rectangular_image_to_square_when_requested(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi GD tidak aktif di CLI ini.');
        }

        Storage::fake('public');

        $wideFile = UploadedFile::fake()->image('wide-latte.jpg', 1200, 675);
        $url = ImageOptimizer::optimizeAndStore($wideFile, 'Wide Latte', 'menus', true);

        $this->assertStringStartsWith('/storage/menus/wide-latte-', $url);
        $relativePath = ltrim(str_replace('/storage/', '', $url), '/');
        Storage::disk('public')->assertExists($relativePath);

        $dimensions = getimagesize(Storage::disk('public')->path($relativePath));
        $this->assertIsArray($dimensions);
        $this->assertSame(675, $dimensions[0]);
        $this->assertSame(675, $dimensions[1]);
    }

    public function test_crop_square_file_in_place_crops_rectangular_file_to_1_to_1(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi GD tidak aktif di CLI ini.');
        }

        Storage::fake('public');

        $fake = UploadedFile::fake()->image('rect_menu.jpeg', 1200, 600);
        $targetPath = Storage::disk('public')->path('rect_menu.jpeg');
        copy($fake->getRealPath(), $targetPath);

        ImageOptimizer::cropSquareFileInPlace($targetPath);

        $dimensions = getimagesize($targetPath);
        $this->assertIsArray($dimensions);
        $this->assertSame(600, $dimensions[0]);
        $this->assertSame(600, $dimensions[1]);
    }
}
