<div class="mx-auto max-w-3xl space-y-5">
    <x-ui.page-header :title="__('app.nav.settings')" :subtitle="__('app.settings.subtitle')" />

    <form wire:submit="save" class="space-y-5" novalidate>
        <x-ui.card :title="__('app.settings.account')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input :label="__('app.auth.name')" model="name" />
                <x-ui.input :label="__('app.auth.phone')" model="phone" type="tel" dir="ltr" />
            </div>
        </x-ui.card>

        <x-ui.card :title="__('app.onboarding.steps.profile')">
            @include('livewire.onboarding.steps.profile')
        </x-ui.card>

        <x-ui.card :title="__('app.onboarding.steps.goal')">
            @include('livewire.onboarding.steps.goal')
        </x-ui.card>

        <x-ui.card :title="__('app.onboarding.steps.preferences')">
            @include('livewire.onboarding.steps.preferences')
        </x-ui.card>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('member.safety') }}" wire:navigate class="text-sm font-semibold text-brand-700 hover:underline">{{ __('app.safety.rescreen_now') }}</a>
            <x-ui.button type="submit" loading="save">{{ __('app.actions.save') }}</x-ui.button>
        </div>
    </form>

    <livewire:settings.coach-access />
</div>
