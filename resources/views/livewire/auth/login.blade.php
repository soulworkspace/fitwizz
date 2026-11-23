<div>
    <x-ui.card>
        @if ($coach)
            <x-ui.badge color="blue" class="mb-3">{{ __('app.coach.portal') }}</x-ui.badge>
        @endif
        <h1 class="text-xl font-extrabold text-slate-900">{{ $coach ? __('app.coach.login') : __('app.auth.welcome_back') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $coach ? __('app.coach.login_subtitle') : __('app.auth.login_subtitle') }}</p>

        <form wire:submit="authenticate" class="mt-5 space-y-4" novalidate>
            <x-ui.input :label="__('app.auth.email_or_phone')" model="login" autocomplete="username" data-autofocus dir="ltr" />
            <x-ui.input :label="__('app.auth.password')" model="password" type="password" autocomplete="current-password" dir="ltr" />

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" wire:model="remember" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                {{ __('app.auth.remember') }}
            </label>

            <x-ui.button type="submit" loading="authenticate" class="w-full">{{ __('app.auth.login') }}</x-ui.button>
        </form>
    </x-ui.card>

    <div class="mt-4 space-y-2 text-center text-sm text-slate-600">
        @if ($coach)
            <p>{{ __('app.coach.no_account') }}
                <a href="{{ route('coach.register') }}" wire:navigate class="font-semibold text-brand-700 hover:underline">{{ __('app.coach.register') }}</a></p>
            <p><a href="{{ route('login') }}" wire:navigate class="text-slate-500 hover:underline">{{ __('app.coach.member_login') }}</a></p>
        @else
            <p>{{ __('app.auth.no_account') }}
                <a href="{{ route('register') }}" wire:navigate class="font-semibold text-brand-700 hover:underline">{{ __('app.auth.register') }}</a></p>
            <p><a href="{{ route('coach.login') }}" wire:navigate class="text-slate-500 hover:underline">{{ __('app.coach.are_you_coach') }}</a></p>
        @endif
    </div>
</div>
