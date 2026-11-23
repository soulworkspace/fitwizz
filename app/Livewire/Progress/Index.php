<?php

declare(strict_types=1);

namespace App\Livewire\Progress;

use App\Livewire\Concerns\InteractsWithUser;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
final class Index extends Component
{
    use InteractsWithUser;
    use WithPagination;

    public string $measured_on = '';

    public string $weight_kg = '';

    public string $waist_cm = '';

    public string $hip_cm = '';

    public string $body_fat_pct = '';

    public function mount(): void
    {
        $this->measured_on = $this->localNow()->toDateString();
    }

    public function addMeasurement(): void
    {
        $data = $this->validate([
            'measured_on' => ['required', 'date', 'before_or_equal:today'],
            'weight_kg' => ['nullable', 'numeric', 'between:30,300', 'required_without_all:waist_cm,hip_cm,body_fat_pct'],
            'waist_cm' => ['nullable', 'numeric', 'between:40,250'],
            'hip_cm' => ['nullable', 'numeric', 'between:40,250'],
            'body_fat_pct' => ['nullable', 'numeric', 'between:3,70'],
        ]);

        $values = array_map(
            static fn ($v) => $v === '' || $v === null ? null : round((float) $v, 1),
            array_diff_key($data, ['measured_on' => true]),
        );

        $this->user()->bodyMeasurements()->updateOrCreate(['measured_on' => $data['measured_on']], $values);
        $this->reset('weight_kg', 'waist_cm', 'hip_cm', 'body_fat_pct');
        $this->toast(__('app.progress.measurement_saved'));
    }

    public function deleteMeasurement(int $id): void
    {
        $this->user()->bodyMeasurements()->whereKey($id)->delete();
    }

    public function deleteLog(int $id): void
    {
        // Scoped by owner: another user's id simply matches nothing.
        $this->user()->workoutLogs()->whereKey($id)->delete();
        $this->toast(__('app.progress.log_deleted'));
    }

    public function render(): View
    {
        $user = $this->user();

        return view('livewire.progress.index', [
            'logs' => $user->workoutLogs()->with('planDay')->withCount('sets')
                ->latest('performed_on')->latest('id')->paginate(10),
            'records' => $user->personalRecords()->with('exercise')->latest('achieved_on')->limit(20)->get(),
            'measurements' => $user->bodyMeasurements()->latest('measured_on')->limit(12)->get(),
        ])->title(__('app.nav.progress'));
    }
}
