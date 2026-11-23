@props(['title' => null, 'subtitle' => null])
<section {{ $attributes->class('rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-5') }}>
    @if ($title || isset($actions))
        <header class="mb-3 flex items-start justify-between gap-3">
            <div>
                @if ($title)<h2 class="text-base font-bold text-slate-900">{{ $title }}</h2>@endif
                @if ($subtitle)<p class="mt-0.5 text-sm text-slate-500">{{ $subtitle }}</p>@endif
            </div>
            @isset($actions)<div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>@endisset
        </header>
    @endif
    {{ $slot }}
</section>
