@props(['title', 'subtitle' => null])
<div {{ $attributes->class('mb-5 flex flex-wrap items-end justify-between gap-3') }}>
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
