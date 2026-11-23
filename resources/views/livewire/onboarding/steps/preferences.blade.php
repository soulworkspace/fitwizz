{{-- Expects a PreferenceForm bound as "prefs" on the parent component. --}}
@php
    $days = collect(range(1, 7))->mapWithKeys(fn (int $d) => [(string) $d => __('app.days_short.' . $d)])->all();
    $diets = collect(\App\Livewire\Forms\PreferenceForm::DIETS)->mapWithKeys(fn ($d) => [$d => __('app.diets.' . $d)])->all();
    $budgets = collect(\App\Livewire\Forms\PreferenceForm::BUDGETS)->mapWithKeys(fn ($b) => [$b => __('app.budgets.' . $b)])->all();
    $minutes = collect(\App\Livewire\Forms\PreferenceForm::SESSION_MINUTES)->mapWithKeys(fn ($m) => [(string) $m => __('app.prefs.minutes', ['n' => $m])])->all();
@endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-ui.chip-group :label="__('app.prefs.training_days')" model="prefs.training_days" :options="$days" />
        <p class="mt-2 text-xs text-slate-500">{{ __('app.prefs.training_days_hint') }}</p>
    </div>
    <x-ui.select :label="__('app.prefs.session_minutes')" model="prefs.session_minutes" :options="$minutes" />
    <x-ui.select :label="__('app.prefs.diet_type')" model="prefs.diet_type" :options="$diets" />
    <x-ui.select :label="__('app.prefs.budget')" model="prefs.budget" :options="$budgets" />
    <div class="hidden sm:block"></div>
    <x-ui.input :label="__('app.prefs.allergies')" model="prefs.allergies" :hint="__('app.prefs.list_hint')" />
    <x-ui.input :label="__('app.prefs.avoided_foods')" model="prefs.avoided_foods" :hint="__('app.prefs.list_hint')" />
</div>
