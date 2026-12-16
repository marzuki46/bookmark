<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\WebsiteTrackingEntry;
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

    public function __construct(
        private readonly int $entryId,
        private readonly string $sourcePath,
        private readonly ?string $oldPath = null,
    ) {}

    public function handle(ImageOptimizationService $images): void
    {
        $entry = WebsiteTrackingEntry::query()->find($this->entryId);
        $disk = Storage::disk('local');

        if (! $entry || $entry->image_path !== $this->sourcePath || ! $disk->exists($this->sourcePath)) {
            return;
        }

        try {
            $webpPath = $images->storePathAsWebp($this->sourcePath, 'website-tracking/'.$entry->tracker()->value('user_id'));
            $entry->update([
                'image_path' => $webpPath,
                'image_processing_status' => 'ready',
            ]);
            $disk->delete($this->sourcePath);
            if ($this->oldPath && $this->oldPath !== $this->sourcePath) {
                $disk->delete($this->oldPath);
            }
        } catch (Throwable $exception) {
            report($exception);
            $entry->update(['image_processing_status' => 'failed']);
        }
    }
}
