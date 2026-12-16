<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class WebsiteTrackingEntry extends Model
{
    protected $fillable = ['website_tracker_id', 'tracked_at', 'title', 'effect_status', 'description', 'effect_summary', 'image_path', 'image_processing_status'];

    protected function casts(): array
    {
        return ['tracked_at' => 'date'];
    }

    public function tracker(): BelongsTo
    {
        return $this->belongsTo(WebsiteTracker::class, 'website_tracker_id');
    }
}
