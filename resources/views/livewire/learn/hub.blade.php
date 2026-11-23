<div class="space-y-5">
    <x-ui.page-header :title="__('app.nav.learn')" :subtitle="__('app.learn.subtitle')" />

    <div class="-mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0" role="tablist">
        @foreach (\App\Livewire\Learn\Hub::TABS as $t)
            <button type="button" role="tab" wire:click="$set('tab', '{{ $t }}')" aria-selected="{{ $tab === $t ? 'true' : 'false' }}"
                class="whitespace-nowrap rounded-full px-4 py-2 text-sm font-semibold ring-1 transition {{ $tab === $t ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-slate-600 ring-slate-200' }}">
                {{ __('app.learn.tabs.' . $t) }}
            </button>
        @endforeach
    </div>

    <div wire:loading.delay.class="opacity-50">
        @if ($tab === 'recovery')
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['rest', 'sleep', 'mobility', 'deload'] as $k)
                    <x-ui.card :title="__('learn.recovery.' . $k . '.title')">
                        <p class="text-sm leading-relaxed text-slate-600">{{ __('learn.recovery.' . $k . '.body') }}</p>
                    </x-ui.card>
                @endforeach
            </div>
            <x-ui.alert type="error" class="mt-4">
                <p class="font-semibold">{{ __('learn.red_flags.title') }}</p>
                <ul class="mt-1 list-disc space-y-0.5 ps-5">
                    @foreach (__('learn.red_flags.items') as $flag)<li>{{ $flag }}</li>@endforeach
                </ul>
            </x-ui.alert>

        @elseif ($tab === 'nutrition')
            @unless ($nutrition['numeric'])
                <x-ui.alert type="warning" class="mb-4">{{ __('learn.nutrition.restricted', ['reasons' => collect($nutrition['restricted_reasons'])->map(fn ($r) => __('supplements.reasons.' . $r))->implode('، ')]) }}</x-ui.alert>
            @endunless
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.card :title="__('learn.nutrition.plate.title')">
                    <ul class="space-y-1.5 text-sm text-slate-600">
                        @foreach (__('learn.nutrition.plate.items') as $line)<li>• {{ $line }}</li>@endforeach
                    </ul>
                </x-ui.card>
                <x-ui.card :title="__('learn.nutrition.protein.title')">
                    @if ($nutrition['protein_g'])
                        <p class="text-2xl font-extrabold text-brand-700" dir="ltr">{{ $nutrition['protein_g'][0] }}–{{ $nutrition['protein_g'][1] }} g</p>
                        <p class="text-xs text-slate-500">{{ __('learn.nutrition.protein.per_day') }}</p>
                    @endif
                    <p class="mt-2 text-sm text-slate-600">{{ __('learn.nutrition.protein.body') }}</p>
                </x-ui.card>
                <x-ui.card :title="__('learn.nutrition.goal_focus')">
                    <p class="text-sm leading-relaxed text-slate-600">{{ __('learn.nutrition.focus.' . $nutrition['goal']) }}</p>
                </x-ui.card>
                <x-ui.card :title="__('learn.nutrition.your_prefs')">
                    <dl class="space-y-1 text-sm">
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">{{ __('app.prefs.diet_type') }}</dt><dd class="font-medium">{{ __('app.diets.' . $nutrition['diet_type']) }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">{{ __('app.prefs.allergies') }}</dt><dd class="font-medium">{{ $nutrition['allergies'] ? implode('، ', $nutrition['allergies']) : '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">{{ __('app.prefs.avoided_foods') }}</dt><dd class="font-medium">{{ $nutrition['avoided_foods'] ? implode('، ', $nutrition['avoided_foods']) : '—' }}</dd></div>
                    </dl>
                    <p class="mt-3 text-sm text-slate-600">{{ __('learn.nutrition.budget.' . $nutrition['budget']) }}</p>
                </x-ui.card>
            </div>
            <p class="mt-4 text-xs text-slate-500">{{ __('learn.nutrition.disclaimer') }}</p>

        @elseif ($tab === 'hydration')
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.card :title="__('learn.hydration.daily')">
                    @if ($nutrition['water_ml'])
                        <p class="text-2xl font-extrabold text-sky-700" dir="ltr">{{ number_format($nutrition['water_ml'][0] / 1000, 1) }}–{{ number_format($nutrition['water_ml'][1] / 1000, 1) }} L</p>
                    @endif
                    <p class="mt-2 text-sm text-slate-600">{{ __('learn.hydration.body') }}</p>
                </x-ui.card>
                <x-ui.card :title="__('learn.hydration.training')">
                    <p class="text-2xl font-extrabold text-sky-700" dir="ltr">+{{ $nutrition['training_extra_ml'][0] }}–{{ $nutrition['training_extra_ml'][1] }} ml / h</p>
                    <p class="mt-2 text-sm text-slate-600">{{ __('learn.hydration.training_body') }}</p>
                </x-ui.card>
            </div>
            <x-ui.alert type="info" class="mt-4">{{ __('learn.hydration.tip') }}
                <a href="{{ route('member.reminders') }}" wire:navigate class="font-semibold underline">{{ __('app.reminders.manage') }}</a>
            </x-ui.alert>

        @else
            <x-ui.alert type="warning" class="mb-4">{{ __('supplements.disclaimer') }}</x-ui.alert>
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach ($supplements as $sup)
                    <x-ui.card :title="$sup['title']" wire:key="sup-{{ $sup['key'] }}">
                        <p class="text-sm text-slate-600">{{ $sup['summary'] }}</p>
                        <p class="mt-2 text-xs text-slate-500"><span class="font-semibold">{{ __('supplements.labels.evidence') }}:</span> {{ $sup['evidence'] }}</p>
                        <p class="mt-2 text-xs text-slate-500"><span class="font-semibold">{{ __('supplements.labels.cautions') }}:</span> {{ $sup['cautions'] }}</p>
                        @if ($sup['clinician_warning'])
                            <div class="mt-3 rounded-lg bg-red-50 p-2 text-xs text-red-800">
                                {{ __('supplements.clinician_warning') }}
                                @if ($sup['warning_reasons'])<span class="block font-semibold">({{ implode('، ', $sup['warning_reasons']) }})</span>@endif
                            </div>
                        @endif
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    </div>
</div>
