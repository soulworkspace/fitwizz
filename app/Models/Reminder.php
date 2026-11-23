<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReminderType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    protected $fillable = ['type', 'time_of_day', 'days', 'channel', 'is_active'];

    protected $attributes = ['days' => '[1,2,3,4,5,6,7]'];

    protected function casts(): array
    {
        return [
            'type' => ReminderType::class,
            'days' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
