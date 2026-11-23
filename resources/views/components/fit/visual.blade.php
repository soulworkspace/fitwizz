{{--
    Photo slot with art fallback. Drop a photo at public/images/fitwise/{name}.(webp|jpg|png)
    and it replaces the vector art automatically (darkened for text contrast).
--}}
@props(['name' => 'hero', 'aspect' => 'aspect-[4/5]', 'eager' => false, 'alt' => ''])
@php
    $photo = collect(['webp', 'jpg', 'jpeg', 'png'])
        ->map(fn ($ext) => "images/fitwise/{$name}.{$ext}")
        ->first(fn ($path) => is_file(public_path($path)));
@endphp
<div {{ $attributes->class("relative isolate overflow-hidden bg-ink-900 {$aspect}") }}>
    @if ($photo)
        <img src="{{ asset($photo) }}" alt="{{ $alt }}" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async"
             @if ($eager) fetchpriority="high" @endif class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-ink-950/85 via-ink-950/20 to-transparent"></div>
    @else
        <div class="absolute inset-0 bg-gradient-to-br from-ink-800 via-ink-900 to-ink-950"></div>
        <x-fit.art :name="$name" class="absolute inset-0" />
    @endif
    {{ $slot }}
</div>
