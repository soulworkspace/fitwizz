@props(['title', 'icon' => 'file'])
<div {{ $attributes->class('flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-200 px-6 py-10 text-center') }}>
    <x-ui.icon :name="$icon" class="h-10 w-10 text-slate-300" />
    <h3 class="mt-3 text-sm font-bold text-slate-700">{{ $title }}</h3>
    @if ($slot->isNotEmpty())
        <div class="mt-1 max-w-sm text-sm text-slate-500">{{ $slot }}</div>
    @endif
</div>
