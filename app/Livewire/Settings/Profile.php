<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Actions\Onboarding\CompleteOnboarding;
use App\Enums\GoalType;
use App\Livewire\Concerns\InteractsWithUser;
use App\Livewire\Forms\PreferenceForm;
use App\Livewire\Forms\ProfileForm;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
final class Profile extends Component
{
    use InteractsWithUser;

    public string $name = '';

    public string $phone = '';

    public string $goal = 'general_fitness';

    public ProfileForm $profile;

    public PreferenceForm $prefs;

    public function mount(): void
    {
        $user = $this->user()->load(['profile', 'preference', 'primaryGoal']);
        $this->name = $user->name;
        $this->phone = (string) $user->phone;
        $this->goal = $user->primaryGoal?->type->value ?? GoalType::GeneralFitness->value;
        $this->profile->fillFrom($user->profile);
        $this->prefs->fillFrom($user->preference);
    }

    public function save(CompleteOnboarding $onboarding): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^0[567][0-9]{8}$/', Rule::unique('users', 'phone')->ignore($this->user()->id)],
            'goal' => ['required', Rule::enum(GoalType::class)],
        ]);
        $profile = $this->profile->payload();
        $prefs = $this->prefs->payload();
        $user = $this->user();

        DB::transaction(function () use ($user, $profile, $prefs, $onboarding): void {
            $user->forceFill(['name' => strip_tags(trim($this->name)), 'phone' => $this->phone])->save();
            $user->profile()->updateOrCreate([], $profile);
            $user->preference()->updateOrCreate([], $prefs);
            $onboarding->setPrimaryGoal($user, GoalType::from($this->goal));
        });

        $this->toast(__('app.settings.saved_regenerate'));
    }

    public function render(): View
    {
        return view('livewire.settings.profile')->title(__('app.nav.settings'));
    }
}
