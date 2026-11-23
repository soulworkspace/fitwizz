@props(['type' => 'info'])
@php
    $styles = [
        'info' => 'bg-sky-50 text-sky-800 ring-sky-200',
        'success' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'warning' => 'bg-amber-50 text-amber-900 ring-amber-200',
        'error' => 'bg-red-50 text-red-800 ring-red-200',
    ];
@endphp
<div {{ $attributes->class('flex items-start gap-3 rounded-xl px-4 py-3 text-sm leading-relaxed ring-1 ' . ($styles[$type] ?? $styles['info'])) }} role="alert">
    <x-ui.icon :name="$type === 'success' ? 'check' : 'alert'" class="mt-0.5 h-5 w-5 shrink-0" />
    <div class="flex-1">{{ $slot }}</div>
</div>
