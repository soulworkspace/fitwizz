@php
    $pct = $waterGoal > 0 ? min(100, (int) round($waterToday / $waterGoal * 100)) : 0;
    $liters = fn (int $ml) => rtrim(rtrim(number_format($ml / 1000, 2), '0'), '.');
@endphp
<div class="space-y-5">
    <x-ui.page-header :title="__('pro.health.title')" :subtitle="__('pro.health.subtitle')">
        <div class="inline-flex rounded-xl bg-white p-1 ring-1 ring-ink-100">
            @foreach ([7, 30, 90] as $d)
                <button type="button" wire:click="setRange({{ $d }})"
                        @class([
                            'inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-bold transition',
                            'bg-ink-950 text-white' => $range === $d,
                            'text-ink-600 hover:bg-ink-50' => $range !== $d,
                        ])>
                    {{ __('pro.health.days', ['n' => $d]) }}
                    @if ($d > $maxRange)<x-ui.icon name="lock" class="h-3 w-3" />@endif
                </button>
            @endforeach
        </div>
    </x-ui.page-header>

    {{-- BP alert banner --}}
    @if ($latestBp?->isAlert() && $latestBp->measured_at->gt(now()->subDay()))
        <div @class([
            'flex items-start gap-3 rounded-2xl p-4 ring-1',
            'bg-red-50 text-red-800 ring-red-200' => $latestBp->category !== \App\Models\BloodPressureReading::LOW,
            'bg-sky-50 text-sky-800 ring-sky-200' => $latestBp->category === \App\Models\BloodPressureReading::LOW,
        ]) role="alert">
            <x-ui.icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
            <div class="text-sm">
                <p class="font-bold" dir="ltr">{{ $latestBp->systolic }}/{{ $latestBp->diastolic }} mmHg</p>
                <p class="mt-0.5">{{ __('pro.health.bp_alert.' . $latestBp->category) }}</p>
            </div>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        {{-- Water --}}
        <x-ui.card :title="__('pro.health.water')" :subtitle="$hasWeight ? __('pro.health.water_goal_hint') : __('pro.health.water_goal_default')">
            <div class="flex items-center gap-5">
                <div class="relative h-32 w-32 shrink-0">
                    <svg viewBox="0 0 36 36" class="h-full w-full -rotate-90">
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="currentColor" class="text-sky-100" stroke-width="3.2" />
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="3.2"
                                class="{{ $pct >= 100 ? 'text-brand-500' : 'text-sky-500' }} transition-all duration-700"
                                stroke-dasharray="{{ $pct }} 100" pathLength="100" />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <x-ui.icon name="droplet" class="h-5 w-5 text-sky-500" />
                        <span class="text-xl font-extrabold tabular-nums text-ink-900" dir="ltr">{{ $liters($waterToday) }} L</span>
                        <span class="text-[11px] text-ink-500" dir="ltr">/ {{ $liters($waterGoal) }} L</span>
                    </div>
                </div>
                <div class="grid flex-1 grid-cols-2 gap-2">
                    @foreach ([250 => 'pro.health.glass', 500 => 'pro.health.bottle', 330 => 'pro.health.can', 1000 => 'pro.health.liter'] as $ml => $label)
                        <button type="button" wire:click="addWater({{ $ml }})" wire:loading.attr="disabled"
                                class="rounded-xl bg-sky-50 px-2 py-2 text-center text-xs font-bold text-sky-800 ring-1 ring-sky-100 transition hover:bg-sky-100 active:scale-95">
                            +{{ $ml }} ml
                            <span class="block text-[10px] font-medium text-sky-600">{{ __($label) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
            <form wire:submit="addCustomWater" class="mt-4 flex gap-2">
                <input type="number" wire:model="customMl" min="50" max="2000" step="50" inputmode="numeric" placeholder="{{ __('pro.health.amount_ml') }}"
                       class="block w-full rounded-xl border-ink-200 text-sm focus:border-sky-500 focus:ring-sky-500">
                <x-ui.button type="submit" variant="secondary" loading="addCustomWater"><x-ui.icon name="plus" class="h-4 w-4" /></x-ui.button>
                <x-ui.button variant="ghost" wire:click="undoWater" :title="__('pro.health.undo')"><x-ui.icon name="undo" class="h-4 w-4" /></x-ui.button>
            </form>
            @error('customMl')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        </x-ui.card>

        {{-- Blood pressure --}}
        <x-ui.card :title="__('pro.health.blood_pressure')" :subtitle="__('pro.health.bp_hint')">
            <form wire:submit="saveBloodPressure" class="space-y-3" novalidate>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['systolic' => 'SYS', 'diastolic' => 'DIA', 'pulse' => '♥'] as $f => $short)
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold text-ink-500">{{ __('pro.health.' . $f) }}</span>
                            <input type="number" wire:model="{{ $f }}" inputmode="numeric" placeholder="{{ $short }}" dir="ltr"
                                   @class(['block w-full rounded-xl text-center text-lg font-bold tabular-nums focus:border-brand-500 focus:ring-brand-500',
                                           'border-red-400' => $errors->has($f), 'border-ink-200' => ! $errors->has($f)])>
                        </label>
                    @endforeach
                </div>
                @foreach (['systolic', 'diastolic', 'pulse'] as $f)
                    @error($f)<p class="text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                @endforeach
                <input type="text" wire:model="bpNote" maxlength="255" placeholder="{{ __('pro.health.note') }}"
                       class="block w-full rounded-xl border-ink-200 text-sm focus:border-brand-500 focus:ring-brand-500">
                <x-ui.button type="submit" loading="saveBloodPressure" class="w-full">{{ __('pro.health.save_reading') }}</x-ui.button>
            </form>

            @if ($recentBp->isNotEmpty())
                <ul class="mt-4 divide-y divide-ink-100 text-sm">
                    @foreach ($recentBp as $r)
                        <li wire:key="bp-{{ $r->id }}" class="flex items-center justify-between gap-2 py-2">
                            <span class="font-bold tabular-nums text-ink-800" dir="ltr">{{ $r->systolic }}/{{ $r->diastolic }}@if ($r->pulse) <span class="text-xs font-medium text-ink-400">· {{ $r->pulse }} bpm</span>@endif</span>
                            <span class="flex items-center gap-2">
                                <x-ui.badge :color="$r->color()">{{ __('pro.health.bp_category.' . $r->category) }}</x-ui.badge>
                                <span class="text-[11px] text-ink-400" dir="ltr">{{ $r->measured_at->format('d/m H:i') }}</span>
                                <button type="button" wire:click="deleteReading({{ $r->id }})" wire:confirm="{{ __('app.actions.confirm_delete') }}" class="text-ink-300 hover:text-red-600">
                                    <x-ui.icon name="trash" class="h-4 w-4" />
                                </button>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        {{-- Sleep & recovery --}}
        <x-ui.card :title="__('pro.health.sleep')" :subtitle="$lastSleep ? __('pro.health.last_sleep', ['h' => $lastSleep->hours]) : __('pro.health.sleep_hint')">
            <form wire:submit="saveSleep" class="space-y-3" novalidate>
                <div class="grid grid-cols-2 gap-2">
                    <label class="block">
                        <span class="mb-1 block text-[11px] font-semibold text-ink-500">{{ __('pro.health.date') }}</span>
                        <input type="date" wire:model="sleptOn" max="{{ now()->toDateString() }}" dir="ltr" class="block w-full rounded-xl border-ink-200 text-sm focus:border-brand-500 focus:ring-brand-500">
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-[11px] font-semibold text-ink-500">{{ __('pro.health.sleep_hours') }}</span>
                        <input type="number" wire:model="sleepHours" step="0.25" min="0" max="24" inputmode="decimal" dir="ltr" class="block w-full rounded-xl border-ink-200 text-center text-lg font-bold tabular-nums focus:border-brand-500 focus:ring-brand-500">
                    </label>
                </div>
                @foreach (['sleepQuality' => 'sleep_quality', 'recovery' => 'recovery'] as $prop => $label)
                    <div>
                        <span class="mb-1 block text-[11px] font-semibold text-ink-500">{{ __('pro.health.' . $label) }}</span>
                        <div class="grid grid-cols-5 gap-1.5">
                            @foreach (range(1, 5) as $v)
                                <button type="button" wire:click="$set('{{ $prop }}', {{ $v }})"
                                        @class(['rounded-lg py-1.5 text-sm font-bold transition',
                                                'bg-indigo-600 text-white' => $this->{$prop} === $v,
                                                'bg-ink-50 text-ink-600 hover:bg-ink-100' => $this->{$prop} !== $v])>{{ $v }}</button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                @foreach (['sleepHours', 'sleptOn'] as $f)
                    @error($f)<p class="text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                @endforeach
                <x-ui.button type="submit" loading="saveSleep" class="w-full" variant="dark">{{ __('pro.health.save_sleep') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>

    {{-- Trends --}}
    <div class="grid gap-5 lg:grid-cols-2">
        <x-ui.card :title="__('pro.health.water_trend')">
            @include('livewire.health.partials.chart', [
                'mode' => 'bar', 'labels' => $series['labels'], 'goal' => $waterGoal, 'unit' => 'ml', 'min' => null, 'max' => null,
                'series' => [['values' => $series['water'], 'color' => 'fill-sky-400', 'name' => __('pro.health.water')]],
                'title' => __('pro.health.water_trend'),
            ])
        </x-ui.card>

        <x-ui.card :title="__('pro.health.bp_trend')">
            @include('livewire.health.partials.chart', [
                'mode' => 'line', 'labels' => $series['labels'], 'goal' => null, 'unit' => 'mmHg', 'min' => 40, 'max' => 160,
                'series' => [
                    ['values' => $series['sys'], 'color' => 'text-rose-500', 'name' => __('pro.health.systolic')],
                    ['values' => $series['dia'], 'color' => 'text-indigo-500', 'name' => __('pro.health.diastolic')],
                ],
                'title' => __('pro.health.bp_trend'),
            ])
            <div class="mt-2 flex gap-4 text-xs text-ink-500">
                <span class="inline-flex items-center gap-1"><span class="h-2 w-4 rounded bg-rose-500"></span>{{ __('pro.health.systolic') }}</span>
                <span class="inline-flex items-center gap-1"><span class="h-2 w-4 rounded bg-indigo-500"></span>{{ __('pro.health.diastolic') }}</span>
            </div>
        </x-ui.card>

        <x-ui.card :title="__('pro.health.sleep_trend')" class="lg:col-span-2">
            <x-slot:actions>
                @if ($avgSleep)<x-ui.badge color="brand">{{ __('pro.health.avg_sleep', ['h' => $avgSleep]) }}</x-ui.badge>@endif
            </x-slot:actions>
            @include('livewire.health.partials.chart', [
                'mode' => 'line', 'labels' => $series['labels'], 'goal' => 8, 'unit' => 'h', 'min' => 0, 'max' => 10,
                'series' => [['values' => $series['sleep'], 'color' => 'text-indigo-500', 'name' => __('pro.health.sleep_hours')]],
                'title' => __('pro.health.sleep_trend'),
            ])
        </x-ui.card>
    </div>

    @unless ($pro)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl bg-gradient-to-br from-ink-950 to-ink-800 p-5 text-white">
            <div>
                <p class="font-bold">{{ __('pro.health.pro_title') }}</p>
                <p class="text-sm text-ink-300">{{ __('pro.health.pro_body') }}</p>
            </div>
            <x-ui.button :href="route('member.upgrade', ['feature' => 'biometric_analytics'])">{{ __('pro.upgrade.go_pro') }}</x-ui.button>
        </div>
    @endunless

    <p class="text-xs text-ink-400">{{ __('pro.health.disclaimer') }}</p>
</div>
