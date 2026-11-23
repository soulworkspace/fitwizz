<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BodyMeasurement extends Model
{
    protected $fillable = ['measured_on', 'weight_kg', 'waist_cm', 'hip_cm', 'body_fat_pct'];

    protected function casts(): array
    {
        return [
            'measured_on' => 'immutable_date',
            'weight_kg' => 'float',
            'waist_cm' => 'float',
            'hip_cm' => 'float',
            'body_fat_pct' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
