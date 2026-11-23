<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full bg-slate-50">
<head>
    @include('partials.head')
</head>
<body class="h-full font-sans text-slate-800 antialiased">
    @persist('toasts')
        @include('partials.toasts')
    @endpersist

    <div class="flex min-h-full flex-col items-center justify-center px-4 py-10">
        <div class="mb-6 flex w-full max-w-md items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-brand-700">
                <img src="/icons/icon-192.png" alt="" class="h-9 w-9 rounded-xl">
                FITWISE
            </a>
            <a href="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}"
               class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 ring-1 ring-slate-200 hover:bg-white">
                {{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}
            </a>
        </div>

        <div class="w-full max-w-md">
            @include('partials.flash')
            {{ $slot }}
        </div>

        <p class="mt-8 max-w-md text-center text-xs leading-relaxed text-slate-500">{{ __('app.disclaimer') }}</p>
    </div>
</body>
</html>
