<div class="space-y-5">
    <x-ui.page-header :title="__('app.nav.plan')" :subtitle="$plan ? $plan->split->label() . ' · ' . $plan->goal_type->label() : null">
        @if ($plan)
            <x-ui.button variant="secondary" :href="route('member.reports')"><x-ui.icon name="download" class="h-4 w-4" /> {{ __('app.reports.export_pdf') }}</x-ui.button>
        @endif
        @if ($plan)
            <x-ui.button wire:click="regenerate" loading="regenerate" wire:confirm="{{ __('app.plan.regenerate_confirm') }}">
                {{ __('app.plan.regenerate') }}
            </x-ui.button>
        @else
            <x-ui.button wire:click="regenerate" loading="regenerate">{{ __('app.plan.create') }}</x-ui.button>
        @endif
    </x-ui.page-header>

    @if (! $plan)
        <x-ui.empty :title="__('app.plan.none')" icon="calendar">{{ __('app.plan.none_hint') }}</x-ui.empty>
    @else
        @if ($plan->status === \App\Enums\PlanStatus::Suspended)
            <x-ui.alert type="warning">{{ __('app.safety.plan_suspended') }}</x-ui.alert>
        @endif

        {{-- Summary --}}
        <div class="grid gap-3 sm:grid-cols-4">
            <x-ui.card>
                <div class="text-xs text-slate-500">{{ __('app.plan.week_structure') }}</div>
                <div class="mt-1 font-bold">{{ __('app.plan.structure', ['s' => $plan->strength_days, 'c' => $plan->cardio_sessions]) }}</div>
            </x-ui.card>
            <x-ui.card>
                <div class="text-xs text-slate-500">{{ __('app.plan.safety_level') }}</div>
                <div class="mt-1"><x-ui.badge :color="$plan->risk_level === \App\Enums\RiskLevel::Clear ? 'brand' : 'amber'">{{ $plan->risk_level->label() }}</x-ui.badge></div>
            </x-ui.card>
            <x-ui.card>
                <div class="text-xs text-slate-500">{{ __('app.plan.timeline') }}</div>
                <div class="mt-1 font-bold">{{ __('app.plan.timeline_range', ['min' => $plan->timeline_min_weeks, 'max' => $plan->timeline_max_weeks]) }}</div>
            </x-ui.card>
            <x-ui.card>
                <div class="text-xs text-slate-500">{{ __('app.plan.review_on') }}</div>
                <div class="mt-1 font-bold" dir="ltr">{{ $plan->review_on->format('Y-m-d') }}</div>
            </x-ui.card>
        </div>
        <p class="text-xs leading-relaxed text-slate-500">{{ __('app.plan.timeline_note', ['weeks' => $plan->review_every_weeks]) }}</p>

        @if (! empty($plan->meta['skipped_patterns']))
            <x-ui.alert type="info">{{ __('app.plan.skipped', ['list' => collect($plan->meta['skipped_patterns'])->map(fn ($p) => __('enums.movement_pattern.' . $p))->implode('، ')]) }}</x-ui.alert>
        @endif

        {{-- Week: client-side day tabs (all days already loaded, zero extra requests) --}}
        <div x-data="{ day: @js($todayIso) }">
            <div class="-mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" role="tablist">
                @foreach ($plan->days as $d)
                    <button type="button" role="tab" x-on:click="day = {{ $d->day_of_week }}"
                        :aria-selected="day === {{ $d->day_of_week }}"
                        class="flex min-w-[4.5rem] flex-col items-center rounded-2xl px-3 py-2 text-xs font-semibold ring-1 transition"
                        :class="day === {{ $d->day_of_week }} ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-slate-600 ring-slate-200'">
                        <span>{{ __('app.days_short.' . $d->day_of_week) }}</span>
                        <span class="mt-0.5 text-[10px] font-medium opacity-80">{{ $d->type->label() }}</span>
                        @if ($d->day_of_week === $todayIso)<span class="mt-1 h-1 w-1 rounded-full bg-current"></span>@endif
                    </button>
                @endforeach
            </div>

            @foreach ($plan->days as $d)
                <div x-show="day === {{ $d->day_of_week }}" x-cloak wire:key="day-{{ $d->id }}">
                    <x-ui.card :title="__('app.days.' . $d->day_of_week) . ($d->focus ? ' — ' . __('app.focus.' . $d->focus) : '')"
                               :subtitle="$d->target_minutes ? __('app.prefs.minutes', ['n' => $d->target_minutes]) : null">
                        @if ($d->items->isNotEmpty() && $plan->status === \App\Enums\PlanStatus::Active && in_array($d->type, [\App\Enums\DayType::Strength, \App\Enums\DayType::Cardio], true))
                            <x-slot:actions>
                                <x-ui.button :href="route('member.workout.log', $d)"><x-ui.icon name="play" class="h-4 w-4" /> {{ __('app.workout.log') }}</x-ui.button>
                            </x-slot:actions>
                        @endif

                        @if ($d->items->isEmpty())
                            <p class="text-sm text-slate-600">{{ __('app.dashboard.rest_text') }}</p>
                        @else
                            @foreach ($d->items->groupBy(fn ($i) => $i->phase->value) as $phase => $items)
                                <h3 class="mb-2 mt-4 text-xs font-bold uppercase tracking-wide text-slate-400 first:mt-0">{{ __('enums.session_phase.' . $phase) }}</h3>
                                <ul class="space-y-2">
                                    @foreach ($items as $item)
                                        @include('livewire.plan.item', ['item' => $item])
                                    @endforeach
                                </ul>
                            @endforeach
                        @endif
                    </x-ui.card>
                </div>
            @endforeach
        </div>

        <x-ui.alert type="info">{{ __('app.plan.safety_reminder') }}</x-ui.alert>
    @endif
</div>
