<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PrMetric;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalRecord extends Model
{
    protected $fillable = ['exercise_id', 'set_log_id', 'metric', 'value', 'achieved_on'];

    protected function casts(): array
    {
        return [
            'metric' => PrMetric::class,
            'value' => 'float',
            'achieved_on' => 'immutable_date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    public function setLog(): BelongsTo
    {
        return $this->belongsTo(SetLog::class);
    }
}
