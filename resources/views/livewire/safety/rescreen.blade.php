<div class="mx-auto max-w-2xl space-y-5">
    <x-ui.page-header :title="__('app.nav.safety')" :subtitle="__('app.safety.subtitle')" />

    @if ($current)
        <x-ui.card :title="__('app.safety.current')">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <x-ui.badge :color="match ($current->risk_level) { \App\Enums\RiskLevel::Clear => 'brand', \App\Enums\RiskLevel::Caution => 'amber', default => 'red' }">
                    {{ $current->risk_level->label() }}
                </x-ui.badge>
                <span class="text-slate-500">{{ __('app.safety.screened_on') }} <span dir="ltr">{{ $current->screened_at->format('Y-m-d') }}</span></span>
                <span class="text-slate-500">· {{ __('app.safety.expires_on') }} <span dir="ltr">{{ $current->expires_at->format('Y-m-d') }}</span></span>
                @if ($current->isClinicianCleared())<x-ui.badge color="blue">{{ __('app.safety.cleared') }}</x-ui.badge>@endif
            </div>
            @if ($current->flags)
                <ul class="mt-3 list-disc space-y-0.5 ps-5 text-sm text-slate-600">
                    @foreach ($current->flags as $flag)<li>{{ __('safety.flags.' . $flag) }}</li>@endforeach
                </ul>
            @endif
        </x-ui.card>
    @endif

    <x-ui.card :title="__('app.safety.update')">
        <form wire:submit="submit" novalidate>
            @include('livewire.onboarding.steps.safety')
            <div class="mt-5 flex justify-end">
                <x-ui.button type="submit" loading="submit">{{ __('app.actions.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
