<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Enums\ActivityLevel;
use App\Enums\Equipment;
use App\Enums\ExperienceLevel;
use App\Enums\TrainingLocation;
use App\Models\Profile;
use Illuminate\Validation\Rule;
use Livewire\Form;

/** Inputs are strings (browser values); payload() returns typed, validated data. */
final class ProfileForm extends Form
{
    public string $birth_date = '';

    public string $sex = '';

    public string $height_cm = '';

    public string $weight_kg = '';

    public string $activity_level = 'light';

    public string $experience_level = 'beginner';

    public string $training_location = 'home';

    /** @var list<string> */
    public array $equipment = [];

    public string $timezone = 'Africa/Algiers';

    public function rules(): array
    {
        return [
            'birth_date' => ['required', 'date', 'before_or_equal:' . now()->subYears(13)->toDateString(), 'after:' . now()->subYears(100)->toDateString()],
            'sex' => ['nullable', Rule::in(['male', 'female'])],
            'height_cm' => ['required', 'integer', 'between:100,250'],
            'weight_kg' => ['required', 'numeric', 'between:30,300'],
            'activity_level' => ['required', Rule::enum(ActivityLevel::class)],
            'experience_level' => ['required', Rule::enum(ExperienceLevel::class)],
            'training_location' => ['required', Rule::enum(TrainingLocation::class)],
            'equipment' => ['array', 'max:' . count(Equipment::cases())],
            'equipment.*' => ['distinct', Rule::enum(Equipment::class)],
            'timezone' => ['required', 'timezone:all'],
        ];
    }

    public function fillFrom(?Profile $profile): void
    {
        if ($profile === null) {
            return;
        }

        $this->birth_date = $profile->birth_date->toDateString();
        $this->sex = (string) $profile->sex;
        $this->height_cm = (string) $profile->height_cm;
        $this->weight_kg = (string) $profile->weight_kg;
        $this->activity_level = $profile->activity_level->value;
        $this->experience_level = $profile->experience_level->value;
        $this->training_location = $profile->training_location->value;
        $this->equipment = $profile->equipment->map(fn (Equipment $e): string => $e->value)->values()->all();
        $this->timezone = $profile->timezone;
    }

    /** @return array<string, mixed> Profile attributes */
    public function payload(): array
    {
        $this->validate();

        return [
            'birth_date' => $this->birth_date,
            'sex' => $this->sex !== '' ? $this->sex : null,
            'height_cm' => (int) $this->height_cm,
            'weight_kg' => round((float) $this->weight_kg, 1),
            'activity_level' => $this->activity_level,
            'experience_level' => $this->experience_level,
            'training_location' => $this->training_location,
            'equipment' => array_values(array_unique(array_map('strval', $this->equipment))),
            'timezone' => $this->timezone,
        ];
    }
}
