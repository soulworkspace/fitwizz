@php
    $steps = [1 => 'profile', 2 => 'goal', 3 => 'preferences', 4 => 'safety'];
@endphp
<div class="mx-auto max-w-2xl">
    <x-ui.page-header :title="__('app.onboarding.title')" :subtitle="__('app.onboarding.subtitle')" />

    {{-- Progress --}}
    <ol class="mb-5 grid grid-cols-4 gap-2" aria-label="{{ __('app.onboarding.progress') }}">
        @foreach ($steps as $n => $key)
            <li>
                <div class="h-1.5 rounded-full {{ $n <= $step ? 'bg-brand-500' : 'bg-slate-200' }}"></div>
                <span class="mt-1.5 block text-xs font-medium {{ $n === $step ? 'text-brand-700' : 'text-slate-400' }}">{{ __('app.onboarding.steps.' . $key) }}</span>
            </li>
        @endforeach
    </ol>

    <x-ui.card :title="__('app.onboarding.steps.' . $steps[$step])" :subtitle="__('app.onboarding.hints.' . $steps[$step])">
        <div wire:key="step-{{ $step }}">
            @include('livewire.onboarding.steps.' . $steps[$step])
        </div>

        <div class="mt-6 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
            @if ($step > 1)
                <x-ui.button variant="secondary" wire:click="back">{{ __('app.actions.back') }}</x-ui.button>
            @else
                <span></span>
            @endif

            @if ($step < \App\Livewire\Onboarding\Wizard::STEPS)
                <x-ui.button wire:click="next" loading="next">{{ __('app.actions.next') }}</x-ui.button>
            @else
                <x-ui.button wire:click="finish" loading="finish">
                    <span wire:loading.remove wire:target="finish">{{ __('app.onboarding.finish') }}</span>
                    <span wire:loading wire:target="finish">{{ __('app.onboarding.building') }}</span>
                </x-ui.button>
            @endif
        </div>
    </x-ui.card>
</div>
