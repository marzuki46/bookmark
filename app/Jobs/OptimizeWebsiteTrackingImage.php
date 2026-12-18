<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\WebsiteTrackingImage;
use App\Services\ImageOptimizationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class OptimizeWebsiteTrackingImage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(private readonly int $imageId) {}

    public function handle(ImageOptimizationService $images): void
    {
        $image = WebsiteTrackingImage::query()->with('entry.tracker')->find($this->imageId);
        $disk = Storage::disk('local');

        if (! $image || ! $disk->exists($image->path)) {
            return;
        }

        try {
            $sourcePath = $image->path;
            $webpPath = $images->storePathAsWebp($sourcePath, 'website-tracking/'.$image->entry->tracker->user_id);
            $dimensions = @getimagesize($disk->path($webpPath));

            $image->update([
                'path' => $webpPath,
                'mime_type' => 'image/webp',
                'width' => $dimensions[0] ?? $image->width,
                'height' => $dimensions[1] ?? $image->height,
                'file_size' => $disk->size($webpPath),
                'processing_status' => 'ready',
            ]);
            $disk->delete($sourcePath);
        } catch (Throwable $exception) {
            report($exception);
            $image->update(['processing_status' => 'failed']);
        }
    }
}
