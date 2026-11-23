@props(['variant' => 'primary', 'type' => 'button', 'loading' => null, 'href' => null, 'navigate' => true, 'size' => 'md'])
@php
    $variants = [
        'primary' => 'bg-brand-500 text-ink-950 shadow-glow hover:bg-brand-400',
        'secondary' => 'bg-white text-ink-800 ring-1 ring-ink-100 hover:bg-ink-50 hover:ring-ink-300',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'ghost' => 'text-ink-600 hover:bg-ink-100',
        'dark' => 'bg-ink-950 text-white hover:bg-ink-800',
        'light' => 'bg-white text-ink-950 hover:bg-brand-50',
        'outline-light' => 'text-white ring-1 ring-white/25 hover:bg-white/10 hover:ring-white/40',
    ];
    $sizes = [
        'md' => 'px-4 py-2.5 text-sm',
        'lg' => 'px-7 py-3.5 text-base',
    ];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-xl font-bold transition duration-200 active:scale-[.98] '
        . 'focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 focus-visible:ring-offset-2 '
        . 'disabled:cursor-not-allowed disabled:opacity-60 '
        . ($sizes[$size] ?? $sizes['md']) . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" @if ($navigate) wire:navigate @endif {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}
        @if ($loading) wire:loading.attr="disabled" wire:target="{{ $loading }}" @endif>
        @if ($loading)
            <svg wire:loading wire:target="{{ $loading }}" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"></circle>
                <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
            </svg>
        @endif
        {{ $slot }}
    </button>
@endif
