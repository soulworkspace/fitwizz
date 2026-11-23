{{-- Expects a SafetyForm bound as "safety" on the parent component. --}}
@php
    $S = \App\Services\Safety\SafetyScreeningService::class;
    $opts = fn (array $keys, string $group) => collect($keys)->mapWithKeys(fn ($k) => [$k => __("safety.options.{$group}.{$k}")])->all();
@endphp
<div class="space-y-5">
    <x-ui.alert type="info">{{ __('safety.intro') }}</x-ui.alert>

    <x-ui.chip-group :label="__('safety.questions.symptoms')" model="safety.answers.symptoms" :options="$opts($S::SYMPTOMS, 'symptoms')" />
    <x-ui.chip-group :label="__('safety.questions.conditions')" model="safety.answers.conditions" :options="$opts($S::CONDITIONS, 'conditions')" />
    <x-ui.chip-group :label="__('safety.questions.injuries')" model="safety.answers.injuries" :options="$opts($S::INJURIES, 'injuries')" />

    <fieldset>
        <legend class="mb-2 text-sm font-medium text-slate-700">{{ __('safety.questions.other') }}</legend>
        <div class="divide-y divide-slate-100 rounded-2xl ring-1 ring-slate-200">
            @foreach ($S::BOOLEAN_QUESTIONS as $q)
                <label class="flex cursor-pointer items-center justify-between gap-4 px-4 py-3 text-sm">
                    <span class="text-slate-700">{{ __('safety.questions.' . $q) }}</span>
                    <input type="checkbox" wire:model="safety.answers.{{ $q }}" class="h-5 w-5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                </label>
            @endforeach
        </div>
    </fieldset>

    @if ($errors->has('safety.*'))
        <x-ui.alert type="error">{{ __('app.errors.check_form') }}</x-ui.alert>
    @endif
    <p class="text-xs leading-relaxed text-slate-500">{{ __('safety.privacy') }}</p>
</div>
