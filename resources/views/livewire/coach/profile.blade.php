<div class="space-y-5">
    <x-ui.page-header :title="__('app.coach_profile.title')" :subtitle="__('app.coach_profile.subtitle')" />

    <x-ui.card :title="__('app.coach_profile.code')" :subtitle="__('app.coach_profile.code_hint')">
        <div x-data="{ copied: false }" class="flex flex-wrap items-center gap-3">
            <code dir="ltr" class="rounded-xl bg-slate-100 px-4 py-2 font-mono text-xl font-bold tracking-[0.25em] text-slate-900">{{ $code }}</code>
            <x-ui.button variant="secondary"
                x-on:click="navigator.clipboard?.writeText(@js($code)); copied = true; setTimeout(() => copied = false, 1500)">
                <span x-show="! copied">{{ __('app.coach_profile.copy') }}</span>
                <span x-show="copied" x-cloak>{{ __('app.coach_profile.copied') }}</span>
            </x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.card>
        <form wire:submit="save" class="space-y-4" novalidate>
            <x-ui.input :label="__('app.coach_profile.headline')" model="headline" :hint="__('app.coach_profile.headline_hint')" maxlength="120" />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input :label="__('app.coach_profile.specialties')" model="specialties" :hint="__('app.coach_profile.specialties_hint')" />
                <x-ui.input :label="__('app.coach_profile.years_experience')" model="years_experience" type="number" min="0" max="60" inputmode="numeric" />
                <x-ui.input :label="__('app.coach_profile.availability')" model="availability" :hint="__('app.coach_profile.availability_hint')" />
                <x-ui.input :label="__('app.coach_profile.location')" model="location" />
            </div>

            @foreach (['certifications' => 4, 'bio' => 5] as $field => $rows)
                <label class="block">
                    <span class="mb-1 block text-sm font-medium text-slate-700">{{ __('app.coach_profile.' . $field) }}</span>
                    <textarea wire:model="{{ $field }}" rows="{{ $rows }}" @class([
                        'block w-full rounded-xl text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500',
                        'border-red-400' => $errors->has($field),
                        'border-slate-300' => ! $errors->has($field),
                    ])></textarea>
                    @if ($field === 'certifications')
                        <span class="mt-1 block text-xs text-slate-500">{{ __('app.coach_profile.certifications_hint') }}</span>
                    @endif
                    @error($field)<span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>@enderror
                </label>
            @endforeach

            <x-ui.input :label="__('app.coach_profile.whatsapp')" model="whatsapp" type="tel" dir="ltr" />

            <div class="space-y-2">
                @foreach (['accepting_clients', 'show_contact'] as $toggle)
                    <label class="flex items-start gap-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="{{ $toggle }}" class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>{{ __('app.coach_profile.' . $toggle) }}</span>
                    </label>
                @endforeach
            </div>

            <x-ui.button type="submit" loading="save">{{ __('app.coach_profile.save') }}</x-ui.button>
        </form>
    </x-ui.card>
</div>
