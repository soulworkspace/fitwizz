import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/livewire/livewire/src/Features/SupportPagination/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/Livewire/**/*.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                // Per-direction stacks defined in resources/views/partials/typography.blade.php.
                sans: ['var(--font-body)', ...defaultTheme.fontFamily.sans],
                display: ['var(--font-display)', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50: '#ecfdf5', 100: '#d1fae5', 200: '#a7f3d0', 300: '#6ee7b7', 400: '#34d399',
                    500: '#10b981', 600: '#059669', 700: '#047857', 800: '#065f46', 900: '#064e3b', 950: '#022c22',
                },
                // Pine neutrals: analogous to brand (hue ~165), low chroma; 950 is deep pine, never black. 50 is paper.
                ink: {
                    50: '#f5f7f2', 100: '#e7ece6', 200: '#d3ddd6', 300: '#b4c3bb', 400: '#8ea39a', 500: '#5a7067',
                    600: '#465c54', 700: '#2f4a42', 800: '#1f3a33', 900: '#173129', 950: '#122822',
                },
                // Warm sand: muted complement that balances the greens.
                sand: { 50: '#fbf8f2', 100: '#f4ede1', 200: '#e8dac2', 600: '#a07d4a', 700: '#866639', 800: '#6b5230' },
            },
            boxShadow: {
                glow: '0 6px 20px -8px rgb(5 150 105 / .35)',
                lift: '0 1px 2px rgb(18 40 34 / .05), 0 10px 28px -14px rgb(18 40 34 / .16)',
            },
            keyframes: {
                marquee: { from: { transform: 'translateX(0)' }, to: { transform: 'translateX(-50%)' } },
                floaty: { '0%,100%': { transform: 'translateY(0)' }, '50%': { transform: 'translateY(-10px)' } },
                pulsedot: { '0%': { boxShadow: '0 0 0 0 rgb(52 211 153 / .7)' }, '100%': { boxShadow: '0 0 0 10px rgb(52 211 153 / 0)' } },
            },
            animation: {
                marquee: 'marquee 38s linear infinite',
                floaty: 'floaty 6s ease-in-out infinite',
                pulsedot: 'pulsedot 1.8s ease-out infinite',
            },
        },
    },
    plugins: [forms],
};
