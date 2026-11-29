@php
    $bars = [
        'calories' => ['label' => __('ai.meal.calories'), 'unit' => 'kcal', 'color' => 'bg-brand-500'],
        'protein_g' => ['label' => __('ai.meal.protein'), 'unit' => 'g', 'color' => 'bg-rose-500'],
        'carbs_g' => ['label' => __('ai.meal.carbs'), 'unit' => 'g', 'color' => 'bg-amber-400'],
        'fats_g' => ['label' => __('ai.meal.fats'), 'unit' => 'g', 'color' => 'bg-indigo-500'],
        'water_ml' => ['label' => __('pro.health.water'), 'unit' => 'ml', 'color' => 'bg-sky-500'],
    ];
@endphp
<div class="space-y-5">
    <x-ui.page-header :title="__('ai.meal.title')" :subtitle="__('ai.meal.subtitle')">
        <div class="inline-flex items-center gap-1 rounded-xl bg-white p-1 ring-1 ring-ink-100">
            <button type="button" wire:click="shiftDay(-1)" class="rounded-lg px-2 py-1 text-ink-600 hover:bg-ink-50">‹</button>
            <span class="px-2 text-sm font-bold text-ink-800" dir="ltr">{{ $isToday ? __('ai.meal.today') : \Carbon\Carbon::parse($date)->format('d/m') }}</span>
            <button type="button" wire:click="shiftDay(1)" @disabled($isToday) class="rounded-lg px-2 py-1 text-ink-600 hover:bg-ink-50 disabled:opacity-30">›</button>
        </div>
    </x-ui.page-header>

    {{-- Totals vs targets --}}
    <x-ui.card>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($bars as $key => $b)
                @php
                    $value = $eaten[$key];
                    $target = $key === 'water_ml' ? $targets['water_ml'] : ($targets['numeric'] ? $targets[$key] : null);
                    $pct = $target ? min(100, (int) round($value / max(1, $target) * 100)) : null;
                @endphp
                <div>
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="text-xs font-semibold text-ink-500">{{ $b['label'] }}</span>
                        <span class="text-[11px] text-ink-400" dir="ltr">@if ($target)/ {{ $target }} {{ $b['unit'] }}@endif</span>
                    </div>
                    <p class="font-display text-2xl font-extrabold tabular-nums text-ink-950" dir="ltr">{{ $key === 'calories' || $key === 'water_ml' ? (int) $value : $value }}<span class="ms-0.5 text-xs font-bold text-ink-400">{{ $b['unit'] }}</span></p>
                    @if ($pct !== null)
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-ink-100"><div class="h-full rounded-full {{ $b['color'] }} transition-all duration-700" style="width: {{ $pct }}%"></div></div>
                    @endif
                </div>
            @endforeach
        </div>
        @if ($targets['numeric'])
            <p class="mt-4 text-xs text-ink-500">
                {{ __('ai.meal.goal.' . $targets['goal']) }}
                @if ($targets['source'] === 'ai_body_scan') · <span class="font-semibold text-brand-700">{{ __('ai.meal.targets_from_scan') }}</span>@endif
            </p>
        @else
            <p class="mt-4 text-xs text-ink-500">{{ __('ai.meal.no_numeric') }}</p>
        @endif
    </x-ui.card>

    <div class="grid gap-5 lg:grid-cols-5">
        {{-- Add a meal --}}
        @if ($isToday)
            <x-ui.card :title="__('ai.meal.add')" :subtitle="__('ai.meal.add_hint')" class="lg:col-span-2">
                <form wire:submit="analyze" class="space-y-3" x-data="{ preview: null }">
                    <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-ink-200 bg-ink-50 p-4 text-center text-sm text-ink-500 hover:border-brand-400">
                        <img x-show="preview" :src="preview" class="max-h-48 rounded-xl object-cover" alt="">
                        <span x-show="!preview" class="flex flex-col items-center gap-1">
                            <x-ui.icon name="camera" class="h-8 w-8 text-brand-600" />
                            {{ __('ai.meal.take_photo') }}
                        </span>
                        <input type="file" accept="image/*" capture="environment" class="sr-only"
                               x-on:change="const f = $event.target.files[0]; if (!f) return;
                                   const c = await fitwizzCompressImage(f, 1280, 0.85, 'meal.jpg');
                                   preview = URL.createObjectURL(c);
                                   $wire.upload('photo', c);">
                    </label>
                    <div wire:loading wire:target="photo" class="text-xs text-ink-500">{{ __('pro.chat.uploading') }}</div>
                    @error('photo')<p class="text-xs font-medium text-red-600">{{ $message }}</p>@enderror

                    <textarea wire:model="description" rows="2" maxlength="1000" dir="auto" placeholder="{{ __('ai.meal.description_placeholder') }}"
                              class="block w-full rounded-xl border-ink-200 text-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                    @error('description')<p class="text-xs font-medium text-red-600">{{ $message }}</p>@enderror

                    <select wire:model="mealType" class="block w-full rounded-xl border-ink-200 text-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">{{ __('ai.meal.type_auto') }}</option>
                        @foreach (\App\Models\MealLog::TYPES as $t)<option value="{{ $t }}">{{ __('ai.meal.types.' . $t) }}</option>@endforeach
                    </select>

                    <x-ui.button type="submit" loading="analyze" class="w-full">
                        <x-ui.icon name="sparkles" class="h-4 w-4" /> {{ __('ai.meal.analyze') }}
                    </x-ui.button>
                    <p class="text-[11px] text-ink-400">
                        {{ __('ai.meal.or_voice') }}
                        @if ($remaining !== null) · {{ trans_choice('ai.voice.remaining', $remaining, ['n' => $remaining]) }}@endif
                    </p>
                </form>
            </x-ui.card>
        @endif

        {{-- Meals of the day --}}
        <div @class(['space-y-4', 'lg:col-span-3' => $isToday, 'lg:col-span-5' => ! $isToday])>
            @foreach (\App\Models\MealLog::TYPES as $type)
                @continue(! isset($meals[$type]))
                <x-ui.card :title="__('ai.meal.types.' . $type)">
                    <ul class="divide-y divide-ink-100">
                        @foreach ($meals[$type] as $m)
                            <li wire:key="meal-{{ $m->id }}" class="flex gap-3 py-3">
                                @if ($m->imageUrl())
                                    <img src="{{ $m->imageUrl() }}" alt="" loading="lazy" class="h-16 w-16 shrink-0 rounded-xl object-cover">
                                @else
                                    <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-ink-50 text-ink-400">
                                        <x-ui.icon :name="$m->source === 'voice' ? 'mic' : 'utensils'" class="h-6 w-6" />
                                    </span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-sm font-semibold text-ink-900" dir="auto">{{ $m->description }}</p>
                                        <button type="button" wire:click="delete({{ $m->id }})" wire:confirm="{{ __('app.actions.confirm_delete') }}" class="shrink-0 text-ink-300 hover:text-red-600">
                                            <x-ui.icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </div>
                                    <p class="mt-0.5 text-xs text-ink-500" dir="ltr">
                                        <strong class="text-ink-800">{{ $m->calories }} kcal</strong> · P {{ $m->protein_g }}g · C {{ $m->carbs_g }}g · F {{ $m->fats_g }}g
                                        · {{ $m->logged_at->format('H:i') }}
                                        @if ($m->confidence) · <span class="uppercase">{{ __('ai.meal.confidence.' . $m->confidence) }}</span>@endif
                                    </p>
                                    @if ($m->ai_advice)
                                        <p class="mt-1 rounded-lg bg-brand-50 px-2 py-1 text-xs text-brand-900" dir="auto">{{ $m->ai_advice }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endforeach
            @if ($meals->isEmpty())
                <x-ui.empty :title="__('ai.meal.empty')" icon="utensils">{{ __('ai.meal.empty_hint') }}</x-ui.empty>
            @endif
        </div>
    </div>
</div>
