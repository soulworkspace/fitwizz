<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Models\Preference;
use Illuminate\Validation\Rule;
use Livewire\Form;

final class PreferenceForm extends Form
{
    public const DIETS = ['omnivore', 'vegetarian', 'vegan', 'pescatarian'];

    public const BUDGETS = ['low', 'medium', 'high'];

    public const SESSION_MINUTES = [20, 30, 45, 60, 75, 90];

    public string $diet_type = 'omnivore';

    /** Comma / Arabic-comma / newline separated free text. */
    public string $allergies = '';

    public string $avoided_foods = '';

    /** @var list<string> ISO days as checkbox strings */
    public array $training_days = ['1', '3', '5'];

    public string $session_minutes = '45';

    public string $budget = 'medium';

    public function rules(): array
    {
        return [
            'diet_type' => ['required', Rule::in(self::DIETS)],
            'allergies' => ['nullable', 'string', 'max:300'],
            'avoided_foods' => ['nullable', 'string', 'max:300'],
            'training_days' => ['required', 'array', 'min:1', 'max:7'],
            'training_days.*' => ['distinct', 'integer', 'between:1,7'],
            'session_minutes' => ['required', Rule::in(array_map('strval', self::SESSION_MINUTES))],
            'budget' => ['required', Rule::in(self::BUDGETS)],
        ];
    }

    public function fillFrom(?Preference $preference): void
    {
        if ($preference === null) {
            return;
        }

        $this->diet_type = $preference->diet_type;
        $this->allergies = implode('، ', $preference->allergies ?? []);
        $this->avoided_foods = implode('، ', $preference->avoided_foods ?? []);
        $this->training_days = array_map('strval', $preference->trainingDays());
        $this->session_minutes = (string) $preference->session_minutes;
        $this->budget = $preference->budget;
    }

    /** @return array<string, mixed> Preference attributes */
    public function payload(): array
    {
        $this->validate();
        $days = array_values(array_unique(array_map('intval', $this->training_days)));
        sort($days);

        return [
            'diet_type' => $this->diet_type,
            'allergies' => self::toList($this->allergies),
            'avoided_foods' => self::toList($this->avoided_foods),
            'training_days' => $days,
            'session_minutes' => (int) $this->session_minutes,
            'budget' => $this->budget,
        ];
    }

    /** @return list<string> */
    private static function toList(?string $text): array
    {
        $items = preg_split('/[,،;\n]+/u', (string) $text) ?: [];
        $items = array_map(static fn (string $s): string => mb_substr(trim(strip_tags($s)), 0, 40), $items);

        return array_slice(array_values(array_unique(array_filter($items, static fn (string $s): bool => $s !== ''))), 0, 15);
    }
}
