{{-- Media slot: fixed aspect, object-cover, graceful fallback (missing src or load error → branded SVG). --}}
@props(['src' => null, 'alt' => '', 'aspect' => 'aspect-[4/3]', 'icon' => 'dumbbell', 'eager' => false])
<figure {{ $attributes->class("relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-brand-50 via-white to-sky-50 ring-1 ring-slate-200 {$aspect}") }}
    x-data="{ failed: {{ $src ? 'false' : 'true' }} }">
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" x-show="! failed" x-on:error="failed = true"
             loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" @if ($eager) fetchpriority="high" @endif
             class="absolute inset-0 h-full w-full object-cover">
    @endif
    <div x-show="failed" @if ($src) x-cloak @endif class="absolute inset-0 grid place-items-center" aria-hidden="true">
        <svg viewBox="0 0 400 300" class="absolute inset-0 h-full w-full text-brand-200" preserveAspectRatio="xMidYMid slice" fill="none">
            <circle cx="320" cy="60" r="90" fill="currentColor" opacity=".35"/>
            <circle cx="70" cy="250" r="110" fill="currentColor" opacity=".25"/>
            <path d="M0 220 C 90 170, 170 260, 260 205 S 380 170, 400 190 V300 H0Z" fill="currentColor" opacity=".4"/>
        </svg>
        <span class="relative inline-flex rounded-2xl bg-white/80 p-4 text-brand-600 shadow-sm ring-1 ring-brand-100 backdrop-blur">
            <x-ui.icon :name="$icon" class="h-10 w-10" />
        </span>
    </div>
    @if ($slot->isNotEmpty())
        <figcaption class="absolute inset-x-0 bottom-0 p-4">{{ $slot }}</figcaption>
    @endif
</figure>
