<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodPressureReading extends Model
{
    public const LOW = 'low';

    public const NORMAL = 'normal';

    public const ELEVATED = 'elevated';

    public const STAGE_1 = 'stage1';

    public const STAGE_2 = 'stage2';

    public const CRISIS = 'crisis';

    /** Categories that raise an on-screen alert. */
    public const ALERTS = [self::LOW, self::STAGE_2, self::CRISIS];

    protected $fillable = ['systolic', 'diastolic', 'pulse', 'measured_at', 'note'];

    protected function casts(): array
    {
        return [
            'systolic' => 'integer',
            'diastolic' => 'integer',
            'pulse' => 'integer',
            'measured_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $r): void {
            $r->category = self::classify($r->systolic, $r->diastolic);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Adult categories (ACC/AHA 2017). Educational only — not a diagnosis. */
    public static function classify(int $sys, int $dia): string
    {
        return match (true) {
            $sys > 180 || $dia > 120 => self::CRISIS,
            $sys < 90 || $dia < 60 => self::LOW,
            $sys >= 140 || $dia >= 90 => self::STAGE_2,
            $sys >= 130 || $dia >= 80 => self::STAGE_1,
            $sys >= 120 => self::ELEVATED,
            default => self::NORMAL,
        };
    }

    public function isAlert(): bool
    {
        return in_array($this->category, self::ALERTS, true);
    }

    public function color(): string
    {
        return match ($this->category) {
            self::NORMAL => 'brand',
            self::ELEVATED, self::STAGE_1 => 'amber',
            self::LOW => 'blue',
            default => 'red',
        };
    }
}
