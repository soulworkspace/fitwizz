<div class="space-y-5">
    <x-ui.page-header :title="__('app.nav.progress')" :subtitle="__('app.progress.subtitle')" />

    <livewire:widgets.consistency lazy />

    <div class="grid gap-5 lg:grid-cols-2">
        {{-- Personal records --}}
        <x-ui.card :title="__('app.progress.records')">
            @forelse ($records as $r)
                <div wire:key="pr-{{ $r->id }}" class="flex items-center justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                    <div>
                        <div class="font-semibold text-slate-800">{{ $r->exercise->name() }}</div>
                        <div class="text-xs text-slate-500">{{ $r->metric->label() }} · <span dir="ltr">{{ $r->achieved_on->format('Y-m-d') }}</span></div>
                    </div>
                    <div class="font-bold tabular-nums text-brand-700" dir="ltr">
                        {{ rtrim(rtrim(number_format($r->value, 2, '.', ''), '0'), '.') }}
                        {{ match ($r->metric) { \App\Enums\PrMetric::MaxReps => __('app.units.reps'), \App\Enums\PrMetric::LongestDuration => __('app.units.sec'), default => __('app.units.kg') } }}
                    </div>
                </div>
            @empty
                <x-ui.empty :title="__('app.progress.no_records')" icon="chart" />
            @endforelse
        </x-ui.card>

        {{-- Measurements (optional) --}}
        <x-ui.card :title="__('app.progress.measurements')" :subtitle="__('app.progress.measurements_hint')">
            <form wire:submit="addMeasurement" class="grid grid-cols-2 gap-3 sm:grid-cols-3" novalidate>
                <x-ui.input :label="__('app.progress.date')" model="measured_on" type="date" class="col-span-2 sm:col-span-1" />
                <x-ui.input :label="__('app.profile.weight_kg')" model="weight_kg" type="number" step="0.1" inputmode="decimal" />
                <x-ui.input :label="__('app.progress.waist_cm')" model="waist_cm" type="number" step="0.1" inputmode="decimal" />
                <x-ui.input :label="__('app.progress.hip_cm')" model="hip_cm" type="number" step="0.1" inputmode="decimal" />
                <x-ui.input :label="__('app.progress.body_fat_pct')" model="body_fat_pct" type="number" step="0.1" inputmode="decimal" />
                <div class="flex items-end"><x-ui.button type="submit" loading="addMeasurement" class="w-full">{{ __('app.actions.save') }}</x-ui.button></div>
            </form>

            @if ($measurements->isNotEmpty())
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-xs text-slate-500">
                            <tr>
                                <th class="py-1 text-start font-medium">{{ __('app.progress.date') }}</th>
                                <th class="py-1 text-start font-medium">{{ __('app.units.kg') }}</th>
                                <th class="py-1 text-start font-medium">{{ __('app.progress.waist_cm') }}</th>
                                <th class="py-1 text-start font-medium">{{ __('app.progress.body_fat_pct') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($measurements as $m)
                                <tr wire:key="m-{{ $m->id }}">
                                    <td class="py-1.5" dir="ltr">{{ $m->measured_on->format('Y-m-d') }}</td>
                                    <td class="py-1.5">{{ $m->weight_kg ?? '—' }}</td>
                                    <td class="py-1.5">{{ $m->waist_cm ?? '—' }}</td>
                                    <td class="py-1.5">{{ $m->body_fat_pct ?? '—' }}</td>
                                    <td class="py-1.5 text-end">
                                        <button type="button" wire:click="deleteMeasurement({{ $m->id }})" wire:confirm="{{ __('app.actions.confirm_delete') }}" class="text-slate-400 hover:text-red-600" aria-label="{{ __('app.actions.delete') }}"><x-ui.icon name="trash" class="h-4 w-4" /></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>

    {{-- History --}}
    <x-ui.card :title="__('app.progress.history')">
        @forelse ($logs as $log)
            <div wire:key="log-{{ $log->id }}" class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.5 text-sm last:border-0">
                <div>
                    <div class="font-semibold text-slate-800">
                        <span dir="ltr">{{ $log->performed_on->format('Y-m-d') }}</span>
                        @if ($log->planDay?->focus) · {{ __('app.focus.' . $log->planDay->focus) }} @endif
                    </div>
                    <div class="text-xs text-slate-500">
                        {{ trans_choice('app.progress.sets_count', $log->sets_count, ['count' => $log->sets_count]) }}
                        @if ($log->duration_min) · {{ __('app.prefs.minutes', ['n' => $log->duration_min]) }} @endif
                        @if ($log->rpe) · RPE {{ $log->rpe }} @endif
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    @if ($log->pain_reported)<x-ui.badge color="red">{{ __('app.progress.pain') }}</x-ui.badge>@endif
                    <button type="button" wire:click="deleteLog({{ $log->id }})" wire:confirm="{{ __('app.actions.confirm_delete') }}" class="text-slate-400 hover:text-red-600" aria-label="{{ __('app.actions.delete') }}">
                        <x-ui.icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        @empty
            <x-ui.empty :title="__('app.progress.no_history')" icon="chart">{{ __('app.progress.no_history_hint') }}</x-ui.empty>
        @endforelse
        <div class="mt-4">{{ $logs->links(data: ['scrollTo' => false]) }}</div>
    </x-ui.card>
</div>
