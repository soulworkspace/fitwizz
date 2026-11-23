<div>
    <x-ui.card>
        @if ($coach)
            <x-ui.badge color="blue" class="mb-3">{{ __('app.coach.portal') }}</x-ui.badge>
        @endif
        <h1 class="text-xl font-extrabold text-slate-900">{{ $coach ? __('app.coach.register') : __('app.auth.create_account') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $coach ? __('app.coach.register_subtitle') : __('app.auth.register_subtitle') }}</p>

        <form wire:submit="register" class="mt-5 space-y-4" novalidate>
            <x-ui.input :label="__('app.auth.name')" model="name" autocomplete="name" data-autofocus />
            <x-ui.input :label="__('app.auth.phone')" model="phone" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="06XXXXXXXX" />
            <x-ui.input :label="$coach ? __('app.auth.email') : __('app.auth.email_optional')" model="email" type="email" autocomplete="email" dir="ltr" />
            <x-ui.input :label="__('app.auth.password')" model="password" type="password" autocomplete="new-password" dir="ltr" :hint="__('app.auth.password_hint')" />
            <x-ui.input :label="__('app.auth.password_confirm')" model="password_confirmation" type="password" autocomplete="new-password" dir="ltr" />

            <label class="flex items-start gap-2 text-sm text-slate-600">
                <input type="checkbox" wire:model="accept_terms" class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span>{{ __('app.auth.accept_terms') }}
                    <a href="{{ route('terms') }}" target="_blank" class="font-semibold text-brand-700 hover:underline">{{ __('app.pages.terms') }}</a></span>
            </label>
            @error('accept_terms')<p class="text-xs font-medium text-red-600">{{ $message }}</p>@enderror

            <x-ui.button type="submit" loading="register" class="w-full">{{ $coach ? __('app.coach.submit_request') : __('app.auth.register') }}</x-ui.button>
        </form>
    </x-ui.card>

    <p class="mt-4 text-center text-sm text-slate-600">
        {{ __('app.auth.have_account') }}
        <a href="{{ route($coach ? 'coach.login' : 'login') }}" wire:navigate class="font-semibold text-brand-700 hover:underline">{{ __('app.auth.login') }}</a>
    </p>
</div>
