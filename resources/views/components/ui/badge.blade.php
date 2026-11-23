@props(['color' => 'slate'])
@php
    $colors = [
        'slate' => 'bg-slate-100 text-slate-700',
        'brand' => 'bg-brand-50 text-brand-700 ring-1 ring-brand-200',
        'amber' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
        'red' => 'bg-red-50 text-red-700 ring-1 ring-red-200',
        'blue' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',
    ];
@endphp
<span {{ $attributes->class('inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ' . ($colors[$color] ?? $colors['slate'])) }}>{{ $slot }}</span>
