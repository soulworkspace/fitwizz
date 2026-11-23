<li x-data="{ alt: false, open: false }" class="rounded-xl bg-slate-50 px-3 py-2.5">
    <div class="flex items-start justify-between gap-3">
        <button type="button" class="text-start" x-on:click="open = !open">
            <span class="block text-sm font-semibold text-slate-800" x-show="!alt">{{ $item->exercise->name() }}</span>
            @if ($item->substitute)
                <span class="block text-sm font-semibold text-sky-700" x-show="alt" x-cloak>{{ $item->substitute->name() }}</span>
            @endif
            <span class="mt-0.5 block text-xs text-slate-500">
                {{ collect($item->exercise->primary_muscles)->map(fn ($m) => __('app.muscles.' . $m))->implode('، ') }}
            </span>
        </button>
        <div class="shrink-0 text-end">
            <div class="text-sm font-bold tabular-nums text-slate-800" dir="ltr">{{ $item->prescriptionLabel() }}</div>
            <div class="text-[11px] text-slate-500">
                @if ($item->rest_sec){{ __('app.plan.rest', ['secs' => $item->rest_sec]) }} · @endif
                @if ($item->intensity){{ __('app.intensity.' . $item->intensity) }}@endif
            </div>
        </div>
    </div>

    <div x-show="open" x-collapse x-cloak class="mt-2 border-t border-slate-200 pt-2 text-xs text-slate-600">
        <ul class="list-disc space-y-0.5 ps-4">
            @foreach ($item->exercise->cuesFor() as $cue)
                <li>{{ $cue }}</li>
            @endforeach
        </ul>
    </div>

    @if ($item->substitute)
        <button type="button" x-on:click="alt = !alt" class="mt-1.5 inline-flex items-center gap-1 text-xs font-semibold text-sky-700 hover:underline">
            <x-ui.icon name="swap" class="h-3.5 w-3.5" />
            <span x-show="!alt">{{ __('app.plan.show_substitute') }}</span>
            <span x-show="alt" x-cloak>{{ __('app.plan.show_original') }}</span>
        </button>
    @endif
</li>
