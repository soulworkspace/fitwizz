<div class="mx-auto max-w-3xl space-y-5">
    <x-ui.page-header :title="__('app.workout.title')"
        :subtitle="__('app.days.' . $day->day_of_week) . ($day->focus ? ' — ' . __('app.focus.' . $day->focus) : '')">
        <x-ui.button variant="secondary" :href="route('member.plan')">{{ __('app.actions.back') }}</x-ui.button>
    </x-ui.page-header>

    <x-ui.alert type="info">{{ __('app.workout.hint') }}</x-ui.alert>

    <form wire:submit="save" class="space-y-4" novalidate>
        @foreach ($day->items as $item)
            @continue(! isset($entries[$item->id]))
            @php
                $entry = $entries[$item->id];
                $current = $entry['exercise_id'] === $item->exercise_id ? $item->exercise : ($item->substitute ?? $item->exercise);
                $timeBased = $item->sets === null || $item->exercise->isTimeBased();
            @endphp
            <x-ui.card wire:key="entry-{{ $item->id }}">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="font-bold text-slate-900">{{ $current->name() }}</h3>
                        <p class="text-xs text-slate-500" dir="ltr">{{ __('app.workout.target') }}: {{ $item->prescriptionLabel() }}</p>
                    </div>
                    @if ($item->substitute)
                        <button type="button" wire:click="swap({{ $item->id }})" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-sky-700 ring-1 ring-sky-200 hover:bg-sky-50">
                            <x-ui.icon name="swap" class="h-4 w-4" /> {{ __('app.workout.swap') }}
                        </button>
                    @endif
                </div>

                <div class="space-y-2">
                    @foreach ($entry['sets'] as $i => $set)
                        <div class="grid grid-cols-[2rem_1fr_1fr] items-center gap-2" wire:key="set-{{ $item->id }}-{{ $i }}">
                            <span class="text-center text-xs font-bold text-slate-400">#{{ $i + 1 }}</span>
                            @if ($timeBased)
                                <input type="number" inputmode="numeric" min="0" wire:model="entries.{{ $item->id }}.sets.{{ $i }}.duration"
                                       placeholder="{{ __('app.workout.seconds') }}" aria-label="{{ __('app.workout.seconds') }}"
                                       class="col-span-2 rounded-xl border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                            @else
                                <input type="number" inputmode="numeric" min="0" wire:model="entries.{{ $item->id }}.sets.{{ $i }}.reps"
                                       placeholder="{{ __('app.workout.reps') }}" aria-label="{{ __('app.workout.reps') }}"
                                       class="rounded-xl border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                                <input type="number" inputmode="decimal" min="0" step="0.5" wire:model="entries.{{ $item->id }}.sets.{{ $i }}.weight"
                                       placeholder="{{ __('app.workout.weight') }}" aria-label="{{ __('app.workout.weight') }}"
                                       class="rounded-xl border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                            @endif
                        </div>
                    @endforeach
                    @error('entries.' . $item->id . '.*')<p class="text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                </div>

                @unless ($timeBased && $item->sets === null)
                    <div class="mt-3 flex gap-2">
                        <x-ui.button variant="ghost" class="!px-2 !py-1 text-xs" wire:click="addSet({{ $item->id }})"><x-ui.icon name="plus" class="h-4 w-4" /> {{ __('app.workout.add_set') }}</x-ui.button>
                        @if (count($entry['sets']) > 1)
                            <x-ui.button variant="ghost" class="!px-2 !py-1 text-xs" wire:click="removeSet({{ $item->id }})">{{ __('app.workout.remove_set') }}</x-ui.button>
                        @endif
                    </div>
                @endunless
            </x-ui.card>
        @endforeach

        <x-ui.card :title="__('app.workout.session')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input :label="__('app.workout.duration_min')" model="duration_min" type="number" inputmode="numeric" min="1" max="600" />
                <x-ui.select :label="__('app.workout.rpe')" model="rpe" :placeholder="__('app.workout.rpe_placeholder')"
                    :options="collect(range(1, 10))->mapWithKeys(fn ($n) => [(string) $n => $n . ' — ' . __('app.rpe.' . $n)])->all()" />
            </div>

            <label class="mt-4 flex items-center gap-2 text-sm font-medium text-slate-700">
                <input type="checkbox" wire:model.live="pain_reported" class="h-5 w-5 rounded border-slate-300 text-red-600 focus:ring-red-500">
                {{ __('app.workout.pain_reported') }}
            </label>

            @if ($pain_reported)
                <div class="mt-3 space-y-3">
                    <x-ui.alert type="error">{{ __('app.workout.pain_warning') }}</x-ui.alert>
                    <x-ui.select :label="__('app.workout.pain_location')" model="pain_location" :placeholder="__('app.actions.choose')"
                        :options="collect(\App\Livewire\Workout\Log::PAIN_LOCATIONS)->mapWithKeys(fn ($p) => [$p => __('app.pain.' . $p)])->all()" />
                </div>
            @endif

            <label class="mt-4 block">
                <span class="mb-1 block text-sm font-medium text-slate-700">{{ __('app.workout.notes') }}</span>
                <textarea wire:model="notes" rows="3" maxlength="1000" class="block w-full rounded-xl border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                @error('notes')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>
        </x-ui.card>

        <div class="sticky bottom-20 z-10 md:bottom-4">
            <x-ui.button type="submit" loading="save" class="w-full shadow-lg">{{ __('app.workout.save') }}</x-ui.button>
        </div>
    </form>
</div>
