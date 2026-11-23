<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full bg-ink-50">
<head>
    @include('partials.head')
</head>
<body class="h-full font-sans text-ink-800 antialiased">
    @persist('toasts')
        @include('partials.toasts')
    @endpersist

    <div class="grid min-h-full lg:grid-cols-[1.05fr_1fr]">
        {{-- Brand / visual panel --}}
        <aside class="relative isolate hidden overflow-hidden bg-ink-950 text-white lg:block">
            <div class="absolute inset-0 -z-10"><x-fit.visual name="auth" aspect="h-full" /></div>
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink-950 via-ink-950/40 to-ink-950/10"></div>
            <div class="flex h-full flex-col justify-between p-10 xl:p-14">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-display text-2xl font-extrabold">
                    <img src="/icons/icon-192.png" alt="" class="h-10 w-10 rounded-xl ring-1 ring-white/10"> FITWISE
                </a>
                <div>
                    @php [$l1, $l2, $l3] = __('app.home.hero_display'); @endphp
                    <p class="text-mega ![font-size:clamp(2.5rem,1.5rem+3vw,4.5rem)]">{{ $l1 }} <span class="text-brand-400">{{ $l2 }}</span> {{ $l3 }}</p>
                    <p class="mt-5 max-w-md leading-relaxed text-ink-300">{{ __('app.home.final_body') }}</p>
                </div>
            </div>
        </aside>

        {{-- Form panel --}}
        <div class="flex min-h-full flex-col px-4 py-6 sm:px-8">
            <div class="mx-auto flex w-full max-w-md items-center justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-2 font-display text-2xl font-extrabold text-ink-950 lg:invisible">
                    <img src="/icons/icon-192.png" alt="" class="h-9 w-9 rounded-xl"> FITWISE
                </a>
                <a href="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}"
                   class="rounded-xl px-3 py-2 text-sm font-bold text-ink-600 ring-1 ring-ink-100 transition hover:bg-white">
                    {{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}
                </a>
            </div>

            <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">
                @include('partials.flash')
                {{ $slot }}
            </div>

            <p class="mx-auto max-w-md text-center text-xs leading-relaxed text-ink-400">{{ __('app.disclaimer') }}</p>
        </div>
    </div>
</body>
</html>
