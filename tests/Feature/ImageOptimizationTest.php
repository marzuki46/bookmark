<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\ImageOptimizationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ImageOptimizationTest extends TestCase
{
    public function test_uploaded_image_is_stored_as_webp(): void
    {
        Storage::fake('public');

        $path = app(ImageOptimizationService::class)->storeAsWebp(
            UploadedFile::fake()->image('gsc-capture.png', 1200, 800),
            'website-tracking/1',
        );

        self::assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
    }
}
