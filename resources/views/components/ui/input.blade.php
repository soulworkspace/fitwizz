@props(['label' => null, 'model', 'type' => 'text', 'hint' => null, 'live' => false])
<label class="block">
    @if ($label)
        <span class="mb-1 block text-sm font-medium text-slate-700">{{ $label }}</span>
    @endif
    <input type="{{ $type }}"
        @if ($live) wire:model.live.debounce.350ms="{{ $model }}" @else wire:model="{{ $model }}" @endif
        {{ $attributes->class([
            'block w-full rounded-xl text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500',
            'border-red-400' => $errors->has($model),
            'border-slate-300' => ! $errors->has($model),
        ]) }}>
    @if ($hint)
        <span class="mt-1 block text-xs text-slate-500">{{ $hint }}</span>
    @endif
    @error($model)
        <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>
    @enderror
</label>
