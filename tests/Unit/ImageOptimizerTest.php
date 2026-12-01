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
}
