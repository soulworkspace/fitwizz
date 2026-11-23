<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoachClientLink extends Model
{
    public const SCOPES = ['plans', 'logs', 'progress', 'screening'];

    /** consent_granted_at is set only by the client's own consent action. */
    protected $fillable = ['scopes'];

    protected $attributes = ['scopes' => '[]'];

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'consent_granted_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNotNull('consent_granted_at')->whereNull('revoked_at');
    }

    public function isActive(): bool
    {
        return $this->consent_granted_at !== null && $this->revoked_at === null;
    }
}
