<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ActivityLevel;
use App\Enums\Equipment;
use App\Enums\ExperienceLevel;
use App\Enums\TrainingLocation;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    protected $fillable = [
        'birth_date', 'sex', 'height_cm', 'weight_kg', 'activity_level',
        'experience_level', 'training_location', 'equipment', 'country_code', 'timezone',
    ];

    protected $attributes = ['equipment' => '[]'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'immutable_date',
            'height_cm' => 'integer',
            'weight_kg' => 'float',
            'activity_level' => ActivityLevel::class,
            'experience_level' => ExperienceLevel::class,
            'training_location' => TrainingLocation::class,
            'equipment' => AsEnumCollection::class . ':' . Equipment::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function age(): int
    {
        return $this->birth_date->age;
    }

    public function isMinor(): bool
    {
        return $this->age() < 18;
    }

    public function bmi(): float
    {
        $m = $this->height_cm / 100;

        return round($this->weight_kg / ($m * $m), 1);
    }

    /** @return list<string> equipment values usable for selection (gym implies full inventory). */
    public function availableEquipment(): array
    {
        if ($this->training_location === TrainingLocation::Gym) {
            return Equipment::values();
        }

        return $this->equipment->map(fn (Equipment $e): string => $e->value)->values()->all();
    }
}
