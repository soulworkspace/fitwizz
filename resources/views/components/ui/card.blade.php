@props(['title' => null, 'subtitle' => null])
<section {{ $attributes->class('rounded-3xl bg-white p-5 shadow-lift ring-1 ring-ink-100 sm:p-6') }}>
    @if ($title || isset($actions))
        <header class="mb-4 flex items-start justify-between gap-3">
            <div class="min-w-0">
                @if ($title)<h2 class="font-display text-xl font-extrabold text-ink-950">{{ $title }}</h2>@endif
                @if ($subtitle)<p class="mt-1 text-sm leading-relaxed text-ink-500">{{ $subtitle }}</p>@endif
            </div>
            @isset($actions)<div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>@endisset
        </header>
    @endif
    {{ $slot }}
</section>
