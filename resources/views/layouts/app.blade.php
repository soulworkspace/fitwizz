<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full bg-slate-50">
<head>
    @include('partials.head')
</head>
<body class="h-full font-sans text-slate-800 antialiased">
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
            <div class="mx-auto w-full max-w-5xl px-4 py-5 sm:px-6 lg:px-8">
                @include('partials.flash')
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
