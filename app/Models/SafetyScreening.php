<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafetyScreening extends Model
{
    /** clinician_cleared_at / cleared_by are never mass-assignable (staff action only). */
    protected $fillable = [
        'answers', 'risk_level', 'referral_required', 'flags', 'contraindications',
        'supplements_restricted', 'is_minor', 'screened_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'flags' => 'array',
            'contraindications' => 'array',
            'risk_level' => RiskLevel::class,
            'referral_required' => 'boolean',
            'supplements_restricted' => 'boolean',
            'is_minor' => 'boolean',
            'screened_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'clinician_cleared_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clearedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleared_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isClinicianCleared(): bool
    {
        return $this->clinician_cleared_at !== null;
    }

    /** Referral without clearance blocks every automatic prescription. */
    public function blocksAutoPrescription(): bool
    {
        return $this->referral_required && ! $this->isClinicianCleared();
    }

    /** Clearance downgrades referral to caution; it never upgrades to clear. */
    public function effectiveRisk(): RiskLevel
    {
        return $this->risk_level === RiskLevel::Referral && $this->isClinicianCleared()
            ? RiskLevel::Caution
            : $this->risk_level;
    }
}
