<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SleepLog extends Model
{
    protected $fillable = ['slept_on', 'hours', 'quality', 'recovery', 'note'];

    protected function casts(): array
    {
        return [
            'slept_on' => 'immutable_date',
            'hours' => 'float',
            'quality' => 'integer',
            'recovery' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
