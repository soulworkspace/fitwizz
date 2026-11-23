<?php

declare(strict_types=1);

namespace App\Livewire\Workout;

use App\Actions\Workout\LogWorkout;
use App\Enums\PlanStatus;
use App\Enums\SessionPhase;
use App\Livewire\Concerns\InteractsWithUser;
use App\Models\PlanDay;
use App\Models\PlanDayExercise;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
final class Log extends Component
{
    use InteractsWithUser;

    public const MAX_SETS = 10;

    public const PAIN_LOCATIONS = ['knee', 'lower_back', 'shoulder', 'wrist', 'ankle', 'hip', 'neck', 'chest', 'other'];

    #[Locked]
    public int $planDayId;

    /** @var array<int, array{exercise_id: int, sets: list<array{reps: string, weight: string, duration: string}>}> keyed by plan item id */
    public array $entries = [];

    public string $duration_min = '';

    public string $rpe = '';

    public bool $pain_reported = false;

    public string $pain_location = '';

    public string $notes = '';

    public function mount(PlanDay $planDay): void
    {
        $planDay->load(['plan', 'items']);
        Gate::authorize('update', $planDay->plan);
        abort_unless($planDay->plan->status === PlanStatus::Active, 404);

        $this->planDayId = $planDay->id;

        foreach ($planDay->items as $item) {
            if (in_array($item->phase, [SessionPhase::Main, SessionPhase::Cardio], true)) {
                $this->entries[$item->id] = [
                    'exercise_id' => $item->exercise_id,
                    'sets' => array_fill(0, max(1, min(self::MAX_SETS, $item->sets ?? 1)), ['reps' => '', 'weight' => '', 'duration' => '']),
                ];
            }
        }
    }

    #[Computed]
    public function day(): PlanDay
    {
        return PlanDay::query()
            ->with(['plan', 'items.exercise', 'items.substitute'])
            ->findOrFail($this->planDayId);
    }

    public function swap(int $itemId): void
    {
        /** @var PlanDayExercise|null $item */
        $item = $this->day->items->firstWhere('id', $itemId);
        if ($item === null || $item->substitute_exercise_id === null || ! isset($this->entries[$itemId])) {
            return;
        }

        $this->entries[$itemId]['exercise_id'] = $this->entries[$itemId]['exercise_id'] === $item->exercise_id
            ? $item->substitute_exercise_id
            : $item->exercise_id;
    }

    public function addSet(int $itemId): void
    {
        if (isset($this->entries[$itemId]) && count($this->entries[$itemId]['sets']) < self::MAX_SETS) {
            $this->entries[$itemId]['sets'][] = ['reps' => '', 'weight' => '', 'duration' => ''];
        }
    }

    public function removeSet(int $itemId): void
    {
        if (isset($this->entries[$itemId]) && count($this->entries[$itemId]['sets']) > 1) {
            array_pop($this->entries[$itemId]['sets']);
        }
    }

    protected function rules(): array
    {
        return [
            'entries' => ['array'],
            'entries.*.exercise_id' => ['required', 'integer'],
            'entries.*.sets' => ['array', 'max:' . self::MAX_SETS],
            'entries.*.sets.*.reps' => ['nullable', 'integer', 'between:0,500'],
            'entries.*.sets.*.weight' => ['nullable', 'numeric', 'between:0,1000'],
            'entries.*.sets.*.duration' => ['nullable', 'integer', 'between:0,14400'],
            'duration_min' => ['nullable', 'integer', 'between:1,600'],
            'rpe' => ['nullable', 'integer', 'between:1,10'],
            'pain_reported' => ['boolean'],
            'pain_location' => [Rule::requiredIf(fn (): bool => $this->pain_reported), 'nullable', Rule::in(self::PAIN_LOCATIONS)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function save(LogWorkout $logWorkout): void
    {
        $this->validate();

        $result = $logWorkout->execute($this->user(), $this->day, [
            'duration_min' => $this->duration_min,
            'rpe' => $this->rpe,
            'pain_reported' => $this->pain_reported,
            'pain_location' => $this->pain_location,
            'notes' => $this->notes,
        ], $this->entries);

        $prs = count($result['records']);
        session()->flash('success', $prs > 0
            ? trans_choice('app.workout.saved_with_prs', $prs, ['count' => $prs])
            : __('app.workout.saved'));

        if ($this->pain_reported) {
            session()->flash('warning', __('app.workout.pain_warning'));
        }

        $this->redirectRoute('member.progress', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.workout.log', ['day' => $this->day])->title(__('app.workout.title'));
    }
}
