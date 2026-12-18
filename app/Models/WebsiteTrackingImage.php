<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class WebsiteTrackingImage extends Model
{
    protected $fillable = [
        'website_tracking_entry_id',
        'path',
        'original_name',
        'mime_type',
        'width',
        'height',
        'processing_status',
        'sort_order',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(WebsiteTrackingEntry::class, 'website_tracking_entry_id');
    }
}
