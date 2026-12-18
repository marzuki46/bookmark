<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class WebsiteTracker extends Model
{
    protected $fillable = ['user_id', 'name', 'url', 'description', 'image_display_scale'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(WebsiteTrackingEntry::class)->orderByDesc('tracked_at')->orderByDesc('id');
    }

    public function latestEntry(): HasOne
    {
        return $this->hasOne(WebsiteTrackingEntry::class)->latestOfMany('tracked_at');
    }
}
