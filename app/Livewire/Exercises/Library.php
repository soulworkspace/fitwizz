<?php

declare(strict_types=1);

namespace App\Livewire\Exercises;

use App\Enums\Equipment;
use App\Enums\ExperienceLevel;
use App\Enums\MovementPattern;
use App\Models\Exercise;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
final class Library extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $pattern = '';

    #[Url(except: '')]
    public string $level = '';

    #[Url(except: '')]
    public string $equipment = '';

    public function updating(string $name): void
    {
        if (in_array($name, ['q', 'pattern', 'level', 'equipment'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('q', 'pattern', 'level', 'equipment');
        $this->resetPage();
    }

    public function render(): View
    {
        $term = mb_substr(trim($this->q), 0, 60);
        $like = '%' . addcslashes($term, '%_\\') . '%';
        $pattern = MovementPattern::tryFrom($this->pattern);
        $level = ExperienceLevel::tryFrom($this->level);
        $equipment = $this->equipment === 'none' ? 'none' : Equipment::tryFrom($this->equipment);

        $exercises = Exercise::query()->active()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name_en', 'like', $like)->orWhere('name_ar', 'like', $like)->orWhere('slug', 'like', $like)))
            ->when($pattern, fn ($q) => $q->where('pattern', $pattern->value))
            ->when($level, fn ($q) => $q->where('level', $level->value))
            ->when($equipment === 'none', fn ($q) => $q->whereJsonLength('equipment', 0))
            ->when($equipment instanceof Equipment, fn ($q) => $q->whereJsonContains('equipment', $equipment->value))
            ->orderBy('pattern')->orderBy('name_en')
            ->paginate(12);

        return view('livewire.exercises.library', ['exercises' => $exercises])->title(__('app.nav.exercises'));
    }
}
