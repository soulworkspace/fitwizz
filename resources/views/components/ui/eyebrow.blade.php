@props(['tone' => 'light'])
<div {{ $attributes->class([
    'caps flex items-center gap-3 font-display text-sm font-bold tracking-wide',
    'text-brand-700' => $tone === 'light',
    'text-brand-300' => $tone === 'dark',
]) }}>
    <span class="h-[3px] w-8 rounded-full bg-current"></span>
    {{ $slot }}
</div>
