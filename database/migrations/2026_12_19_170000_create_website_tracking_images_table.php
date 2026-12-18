<?php

use App\Models\WebsiteTrackingEntry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('website_tracking_images')) {
            Schema::create('website_tracking_images', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('website_tracking_entry_id')->constrained('website_tracking_entries')->cascadeOnDelete();
                $table->string('path', 500);
                $table->string('original_name', 255)->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->unsignedInteger('width')->nullable();
                $table->unsignedInteger('height')->nullable();
                $table->string('processing_status', 20)->default('ready');
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        Schema::table('website_tracking_images', function (Blueprint $table): void {
            $table->index(['website_tracking_entry_id', 'sort_order'], 'wti_entry_sort_idx');
        });

        WebsiteTrackingEntry::query()->whereNotNull('image_path')->each(function (WebsiteTrackingEntry $entry): void {
            $entry->images()->create([
                'path' => $entry->image_path,
                'original_name' => 'Screenshot lama',
                'processing_status' => $entry->image_processing_status ?? 'ready',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_tracking_images');
    }
};
