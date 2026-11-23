@props(['label' => null, 'model', 'options' => [], 'placeholder' => null, 'live' => false])
<label class="block">
    @if ($label)
        <span class="mb-1 block text-sm font-medium text-slate-700">{{ $label }}</span>
    @endif
    <select
        @if ($live) wire:model.live="{{ $model }}" @else wire:model="{{ $model }}" @endif
        {{ $attributes->class([
            'block w-full rounded-xl text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500',
            'border-red-400' => $errors->has($model),
            'border-slate-300' => ! $errors->has($model),
        ]) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}">{{ $text }}</option>
        @endforeach
    </select>
    @error($model)
        <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>
    @enderror
</label>
