@props(['title', 'subtitle' => null])
<div {{ $attributes->class('relative isolate mb-7 overflow-hidden rounded-3xl bg-gradient-to-br from-brand-50 via-white to-sand-50 px-6 py-7 ring-1 ring-ink-100 sm:px-8 sm:py-8 rtl:bg-gradient-to-bl') }}>
    <div class="bg-grid-dark absolute inset-0 -z-10 opacity-50"></div>
    <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-4">
        <div class="min-w-0">
            <span class="mb-3 block h-1 w-10 rounded-full bg-brand-500"></span>
            <h1 class="font-display text-h1 font-extrabold text-ink-900">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-2 max-w-prose text-sm leading-relaxed text-ink-500">{{ $subtitle }}</p>
            @endif
        </div>
        @if ($slot->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
        @endif
    </div>
</div>
