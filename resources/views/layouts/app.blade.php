<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full bg-ink-50">
<head>
    @include('partials.head')
</head>
<body class="h-full font-sans text-ink-800 antialiased">
    @persist('toasts')
        @include('partials.toasts')
    @endpersist

    <div class="min-h-full md:flex">
        @auth
            @persist('nav')
                @include('partials.nav')
            @endpersist
        @endauth

        <main class="flex-1 pb-24 md:pb-8">
            <div class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 lg:px-10 lg:py-8">
                @include('partials.flash')
                {{ $slot }}
            </div>
        </main>
    </div>

    {{-- Voice-first AI coach: floating mic on every member page, kept alive across wire:navigate. --}}
    @auth
        @if (auth()->user()->isMember() && auth()->user()->isOnboarded())
            @persist('voice-coach')
                <livewire:voice.global-voice-coach />
            @endpersist
        @endif
    @endauth
</body>
</html>
