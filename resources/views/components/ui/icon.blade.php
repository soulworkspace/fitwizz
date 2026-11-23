@props(['name'])
@php
    // Minimal outline icon set (24×24, stroke = currentColor).
    $paths = [
        'home' => 'M3 10.5 12 3l9 7.5M5 9.5V21h5v-6h4v6h5V9.5',
        'calendar' => 'M7 3v3m10-3v3M4 8h16M5 5h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm3 7h2m3 0h2m-7 4h2m3 0h2',
        'chart' => 'M4 20h16M7 16v-5m5 5V7m5 9v-8',
        'dumbbell' => 'M6 7v10M3 9.5v5M18 7v10m3-7.5v5M6 12h12',
        'book' => 'M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Zm0 15A2.5 2.5 0 0 0 6.5 23H20v-5',
        'bell' => 'M6 9a6 6 0 1 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9Zm4 10.5a2 2 0 0 0 4 0',
        'file' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Zm0 0v5h5M9 13h6m-6 4h6',
        'shield' => 'M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3Zm-3 9 2 2 4-4',
        'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0',
        'globe' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0c2.5-2.5 3.5-5.5 3.5-9S14.5 5.5 12 3m0 18c-2.5-2.5-3.5-5.5-3.5-9S9.5 5.5 12 3M3.5 9h17m-17 6h17',
        'logout' => 'M15 4h3a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-3M10 8l-4 4 4 4m-4-4h11',
        'menu' => 'M4 7h16M4 12h16M4 17h16',
        'plus' => 'M12 5v14m-7-7h14',
        'trash' => 'M5 7h14m-9 4v6m4-6v6M9 7V4h6v3m-8 0 1 13h8l1-13',
        'check' => 'm5 12.5 4.5 4.5L19 7.5',
        'swap' => 'M7 7h11l-3-3m3 13H7l3 3',
        'alert' => 'M12 9v4m0 4h.01M10.3 3.9 2.6 17.5A2 2 0 0 0 4.3 20.5h15.4a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
        'play' => 'M7 5v14l11-7L7 5Z',
        'download' => 'M12 4v11m0 0-4-4m4 4 4-4M5 20h14',
        'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14Zm9 3-4.3-4.3',
        'flame' => 'M12 21c-4 0-6.5-2.8-6.5-6.3 0-3.6 2.7-5.6 4-8.7.4 2 1.4 3.3 2.5 3.8.3-2.6 1.5-4.9 3.5-6.8-.3 3.6 3 5.8 3 10.6 0 4.1-2.5 7.4-6.5 7.4Z',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'h-5 w-5']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $paths[$name] ?? $paths['menu'] }}" />
</svg>
