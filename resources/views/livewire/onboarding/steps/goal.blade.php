{{-- Expects a public string $goal on the parent component. --}}
<div>
    <div class="grid gap-3 sm:grid-cols-2">
        @foreach (\App\Enums\GoalType::cases() as $case)
            <label class="cursor-pointer">
                <input type="radio" wire:model.live="goal" value="{{ $case->value }}" class="peer sr-only">
                <div class="h-full rounded-2xl p-4 ring-1 ring-slate-200 transition hover:bg-slate-50 peer-checked:bg-brand-50 peer-checked:ring-2 peer-checked:ring-brand-500">
                    <div class="font-bold text-slate-900">{{ $case->label() }}</div>
                    <p class="mt-1 text-sm text-slate-500">{{ __('app.goals.' . $case->value) }}</p>
                </div>
            </label>
        @endforeach
    </div>
    @error('goal')<p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
</div>
