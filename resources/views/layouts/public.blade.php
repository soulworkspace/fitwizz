<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full scroll-smooth bg-ink-950">
<head>
    @include('partials.head')
</head>
<body class="flex min-h-full flex-col bg-ink-50 font-sans text-ink-800 antialiased">
    @persist('toasts')
        @include('partials.toasts')
    @endpersist

    <header x-data="{ open: false, scrolled: false }" x-on:scroll.window="scrolled = window.scrollY > 8"
            class="sticky top-0 z-40 border-b transition-colors duration-300"
            :class="scrolled ? 'border-white/10 bg-ink-950/90 backdrop-blur-xl' : 'border-transparent bg-ink-950'">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2.5 font-display text-2xl font-extrabold tracking-tight text-white">
                <img src="/icons/icon-192.png" alt="" class="h-9 w-9 rounded-xl ring-1 ring-white/10"> FITWISE
            </a>

            <nav class="hidden items-center gap-1 text-sm font-semibold text-ink-300 md:flex">
                <a href="{{ route('home') }}#features" class="rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-white">{{ __('app.home.nav_features') }}</a>
                <a href="{{ route('safety') }}" wire:navigate.hover class="rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-white">{{ __('app.pages.safety') }}</a>
                <a href="{{ route('help') }}" wire:navigate.hover class="rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-white">{{ __('app.pages.help') }}</a>
                <a href="{{ route('coach.login') }}" wire:navigate.hover class="rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-white">{{ __('app.coach.portal') }}</a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}"
                   class="grid h-10 min-w-10 place-items-center rounded-xl px-2.5 text-sm font-bold text-ink-300 ring-1 ring-white/10 transition hover:bg-white/5 hover:text-white">
                    {{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}
                </a>
                @auth
                    <x-ui.button :href="route('dashboard')" :navigate="false" class="!py-2.5">{{ __('app.home.open_app') }}</x-ui.button>
                @else
                    <a href="{{ route('login') }}" wire:navigate class="hidden rounded-xl px-3 py-2.5 text-sm font-bold text-white transition hover:bg-white/5 sm:inline-block">{{ __('app.auth.login') }}</a>
                    <x-ui.button :href="route('register')" class="!py-2.5">{{ __('app.home.cta_start') }}</x-ui.button>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">@include('partials.flash')</div>
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <footer class="relative isolate overflow-hidden bg-ink-950 text-ink-300">
        <div class="bg-grid absolute inset-0 -z-10 opacity-50"></div>
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 text-sm sm:grid-cols-2 sm:px-6 lg:grid-cols-[2fr_1fr_1fr] lg:px-8">
            <div class="max-w-sm">
                <div class="flex items-center gap-2.5 font-display text-2xl font-extrabold text-white">
                    <img src="/icons/icon-192.png" alt="" class="h-9 w-9 rounded-xl"> FITWISE
                </div>
                <p class="mt-4 leading-relaxed">{{ __('app.home.footer_tagline') }}</p>
            </div>
            <nav class="flex flex-col gap-2.5">
                <a href="{{ route('help') }}" wire:navigate class="transition hover:text-brand-300">{{ __('app.pages.help') }}</a>
                <a href="{{ route('safety') }}" wire:navigate class="transition hover:text-brand-300">{{ __('app.pages.safety') }}</a>
                <a href="{{ route('terms') }}" wire:navigate class="transition hover:text-brand-300">{{ __('app.pages.terms') }}</a>
                <a href="{{ route('privacy') }}" wire:navigate class="transition hover:text-brand-300">{{ __('app.pages.privacy') }}</a>
            </nav>
            <div class="flex flex-col gap-2.5">
                <a href="{{ route('coach.login') }}" wire:navigate class="transition hover:text-brand-300">{{ __('app.coach.portal') }}</a>
                <a href="{{ url('/admin') }}" class="transition hover:text-brand-300">{{ __('app.home.admin') }}</a>
            </div>
        </div>
        <div class="border-t border-white/10">
            <p class="mx-auto max-w-7xl px-4 py-5 text-xs leading-relaxed text-ink-400 sm:px-6 lg:px-8">
                © <span class="num">{{ date('Y') }}</span> FITWISE · {{ __('app.disclaimer') }}
            </p>
        </div>
    </footer>
</body>
</html>
