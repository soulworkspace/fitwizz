<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaterIntake extends Model
{
    protected $fillable = ['consumed_on', 'amount_ml'];

    protected function casts(): array
    {
        return [
            'consumed_on' => 'immutable_date',
            'amount_ml' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Daily target: ~35 ml per kg body weight, clamped to a sane 1.5–4.5 L range. */
    public static function dailyGoalFor(User $user): int
    {
        $weight = (float) ($user->profile?->weight_kg ?? 0);
        if ($weight <= 0) {
            return 2000;
        }

        $goal = (int) (round($weight * 35 / 50) * 50);

        return max(1500, min(4500, $goal));
    }
}
