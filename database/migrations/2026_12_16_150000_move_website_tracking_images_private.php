<?php

use App\Models\WebsiteTrackingEntry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        WebsiteTrackingEntry::query()
            ->whereNotNull('image_path')
            ->cursor()
            ->each(function (WebsiteTrackingEntry $entry) use ($public, $private): void {
                if (! $public->exists($entry->image_path)) {
                    return;
                }

                $private->put($entry->image_path, $public->get($entry->image_path));
                $public->delete($entry->image_path);
            });
    }

    public function down(): void
    {
        // Private media is intentionally not copied back into a public URL.
    }
};
