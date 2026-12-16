<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Bill extends Model
{
    protected $fillable = [
        'user_id',
        'description',
        'amount',
        'due_date',
        'due_month',
        'status',
        'category',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'due_month' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currentDueDate(): Carbon
    {
        $month = $this->due_month ?: $this->due_date?->month;
        $day = min($this->due_date?->day ?? 1, now()->startOfYear()->addMonths((int) $month - 1)->daysInMonth);

        return now()->startOfYear()->addMonths((int) $month - 1)->startOfMonth()->addDays($day - 1);
    }
}
