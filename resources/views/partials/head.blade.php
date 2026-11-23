<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#059669">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/favicon.ico">
<link rel="apple-touch-icon" href="/icons/icon-192.png">
<title>{{ isset($title) ? $title . ' · ' : '' }}FITWISE</title>

@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    {{-- Dev fallback until `npm run build` has been run (requires internet). --}}
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { brand: {
            50: '#ecfdf5', 100: '#d1fae5', 200: '#a7f3d0', 300: '#6ee7b7', 400: '#34d399',
            500: '#10b981', 600: '#059669', 700: '#047857', 800: '#065f46', 900: '#064e3b', 950: '#022c22' },
            ink: { 50: '#f5f7f2', 100: '#e7ece6', 200: '#d3ddd6', 300: '#b4c3bb', 400: '#8ea39a', 500: '#5a7067',
            600: '#465c54', 700: '#2f4a42', 800: '#1f3a33', 900: '#173129', 950: '#122822' },
            sand: { 50: '#fbf8f2', 100: '#f4ede1', 200: '#e8dac2', 600: '#a07d4a', 700: '#866639', 800: '#6b5230' } },
            fontFamily: { sans: ['var(--font-body)'], display: ['var(--font-display)'] } } } }; /* mirrors tailwind.config.js */
    </script>
@endif
@include('partials.typography')

<script data-navigate-once>
    window.FitWise = {
        // Re-run after every wire:navigate swap (and on first load).
        init() {
            document.querySelector('[data-autofocus]')?.focus();
        },
    };
    document.addEventListener('livewire:navigated', () => window.FitWise.init());
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }
</script>
