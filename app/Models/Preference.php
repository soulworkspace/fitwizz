<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Preference extends Model
{
    public const DEFAULT_TRAINING_DAYS = [1, 3, 5];

    protected $fillable = [
        'diet_type', 'allergies', 'avoided_foods', 'training_days', 'session_minutes', 'budget',
    ];

    protected $attributes = [
        'allergies' => '[]',
        'avoided_foods' => '[]',
        'training_days' => '[1,3,5]',
    ];

    protected function casts(): array
    {
        return [
            'allergies' => 'array',
            'avoided_foods' => 'array',
            'training_days' => 'array',
            'session_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return list<int> sorted, unique ISO days within 1..7 */
    public function trainingDays(): array
    {
        $days = array_values(array_unique(array_filter(
            array_map('intval', $this->training_days ?? []),
            static fn (int $d): bool => $d >= 1 && $d <= 7,
        )));
        sort($days);

        return $days === [] ? self::DEFAULT_TRAINING_DAYS : $days;
    }
}
