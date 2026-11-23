<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full scroll-smooth bg-white">
<head>
    @include('partials.head')
</head>
<body class="flex min-h-full flex-col font-sans text-slate-800 antialiased">
    @persist('toasts')
        @include('partials.toasts')
    @endpersist

    <header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-100 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-brand-700">
                <img src="/icons/icon-192.png" alt="" class="h-9 w-9 rounded-xl"> FITWISE
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex">
                <a href="{{ route('home') }}#features" class="hover:text-brand-700">{{ __('app.home.nav_features') }}</a>
                <a href="{{ route('safety') }}" wire:navigate.hover class="hover:text-brand-700">{{ __('app.pages.safety') }}</a>
                <a href="{{ route('help') }}" wire:navigate.hover class="hover:text-brand-700">{{ __('app.pages.help') }}</a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50">
                    {{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}
                </a>
                @auth
                    <x-ui.button :href="route('dashboard')" :navigate="false" class="!py-2">{{ __('app.home.open_app') }}</x-ui.button>
                @else
                    <a href="{{ route('login') }}" wire:navigate class="hidden rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:inline-block">{{ __('app.auth.login') }}</a>
                    <x-ui.button :href="route('register')" class="!py-2">{{ __('app.home.cta_start') }}</x-ui.button>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">@include('partials.flash')</div>
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <footer class="border-t border-slate-100 bg-slate-50">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 py-8 text-sm text-slate-600 sm:grid-cols-3 sm:px-6">
            <div>
                <div class="text-lg font-extrabold text-brand-700">FITWISE</div>
                <p class="mt-1 text-xs leading-relaxed">{{ __('app.home.footer_tagline') }}</p>
            </div>
            <nav class="flex flex-col gap-1.5">
                <a href="{{ route('help') }}" wire:navigate class="hover:text-brand-700">{{ __('app.pages.help') }}</a>
                <a href="{{ route('safety') }}" wire:navigate class="hover:text-brand-700">{{ __('app.pages.safety') }}</a>
                <a href="{{ route('terms') }}" wire:navigate class="hover:text-brand-700">{{ __('app.pages.terms') }}</a>
                <a href="{{ route('privacy') }}" wire:navigate class="hover:text-brand-700">{{ __('app.pages.privacy') }}</a>
            </nav>
            <div class="flex flex-col gap-1.5">
                <a href="{{ route('coach.login') }}" wire:navigate class="hover:text-brand-700">{{ __('app.coach.portal') }}</a>
                <a href="{{ url('/admin') }}" class="hover:text-brand-700">{{ __('app.home.admin') }}</a>
            </div>
        </div>
        <p class="border-t border-slate-200 px-4 py-4 text-center text-xs leading-relaxed text-slate-500">
            © {{ date('Y') }} FITWISE · {{ __('app.disclaimer') }}
        </p>
    </footer>
</body>
</html>
