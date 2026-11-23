<div class="space-y-5">
    <x-ui.page-header :title="__('app.nav.exercises')" :subtitle="__('app.library.subtitle')" />

    <x-ui.card>
        <div class="grid gap-3 sm:grid-cols-4">
            <div class="relative sm:col-span-4 lg:col-span-1">
                <x-ui.input model="q" live :placeholder="__('app.library.search')" type="search" class="ps-9" />
                <x-ui.icon name="search" class="pointer-events-none absolute start-3 top-3 h-4 w-4 text-slate-400" />
            </div>
            <x-ui.select model="pattern" live :placeholder="__('app.library.all_patterns')" :options="\App\Enums\MovementPattern::options()" />
            <x-ui.select model="level" live :placeholder="__('app.library.all_levels')" :options="\App\Enums\ExperienceLevel::options()" />
            <x-ui.select model="equipment" live :placeholder="__('app.library.all_equipment')"
                :options="['none' => __('app.profile.bodyweight_only')] + \App\Enums\Equipment::options()" />
        </div>
    </x-ui.card>

    <div wire:loading.delay.class="opacity-50" class="transition">
        @if ($exercises->isEmpty())
            <x-ui.empty :title="__('app.library.empty')" icon="search">
                <button type="button" wire:click="clearFilters" class="mt-2 font-semibold text-brand-700 hover:underline">{{ __('app.library.clear') }}</button>
            </x-ui.empty>
        @else
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($exercises as $ex)
                    <div wire:key="ex-{{ $ex->id }}" x-data="{ open: false }" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-slate-900">{{ $ex->name() }}</h3>
                                @if (app()->getLocale() === 'ar' && $ex->name_ar)
                                    <p class="text-xs text-slate-400" dir="ltr">{{ $ex->name_en }}</p>
                                @endif
                            </div>
                            <x-ui.badge :color="$ex->level === \App\Enums\ExperienceLevel::Beginner ? 'brand' : ($ex->level === \App\Enums\ExperienceLevel::Intermediate ? 'blue' : 'amber')">{{ $ex->level->label() }}</x-ui.badge>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1">
                            <x-ui.badge>{{ $ex->pattern->label() }}</x-ui.badge>
                            @if ($ex->is_low_impact)<x-ui.badge color="brand">{{ __('app.library.low_impact') }}</x-ui.badge>@endif
                        </div>
                        <p class="mt-2 text-xs text-slate-500">
                            {{ collect($ex->primary_muscles)->map(fn ($m) => __('app.muscles.' . $m))->implode('، ') }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $ex->equipment === [] ? __('app.profile.bodyweight_only') : collect($ex->equipment)->map(fn ($e) => __('enums.equipment.' . $e))->implode('، ') }}
                        </p>

                        <button type="button" x-on:click="open = !open" class="mt-3 text-xs font-semibold text-brand-700 hover:underline">
                            <span x-show="!open">{{ __('app.library.details') }}</span><span x-show="open" x-cloak>{{ __('app.library.hide') }}</span>
                        </button>
                        <div x-show="open" x-collapse x-cloak class="mt-2 space-y-2 text-xs text-slate-600">
                            <div>
                                <span class="font-semibold">{{ __('app.library.default_dose') }}:</span>
                                <span dir="ltr">{{ $ex->default_sets }} × {{ $ex->reps_max ? $ex->reps_min . '–' . $ex->reps_max : $ex->duration_sec . 's' }}</span>
                            </div>
                            @if ($ex->cuesFor() !== [])
                                <ul class="list-disc ps-4">@foreach ($ex->cuesFor() as $cue)<li>{{ $cue }}</li>@endforeach</ul>
                            @endif
                            @if ($ex->contraindications !== [])
                                <p class="rounded-lg bg-amber-50 p-2 text-amber-900">
                                    {{ __('app.library.caution_if') }}: {{ collect($ex->contraindications)->map(fn ($t) => __('app.tags.' . $t))->implode('، ') }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $exercises->links(data: ['scrollTo' => false]) }}</div>
        @endif
    </div>
</div>
