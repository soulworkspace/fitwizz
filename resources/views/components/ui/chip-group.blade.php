{{-- Multi-select pill checkboxes bound to an array property. --}}
@props(['model', 'options' => [], 'label' => null, 'live' => false])
<fieldset {{ $attributes }}>
    @if ($label)
        <legend class="mb-2 text-sm font-medium text-slate-700">{{ $label }}</legend>
    @endif
    <div class="flex flex-wrap gap-2">
        @foreach ($options as $value => $text)
            <label class="cursor-pointer">
                <input type="checkbox" value="{{ $value }}" class="peer sr-only"
                    @if ($live) wire:model.live="{{ $model }}" @else wire:model="{{ $model }}" @endif>
                <span class="inline-block rounded-full px-3 py-1.5 text-sm ring-1 ring-slate-300 transition peer-checked:bg-brand-600 peer-checked:text-white peer-checked:ring-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $text }}</span>
            </label>
        @endforeach
    </div>
    @error($model)
        <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>
    @enderror
</fieldset>
