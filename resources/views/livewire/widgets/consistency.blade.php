<div>
    <x-ui.card :title="__('app.progress.consistency')" :subtitle="__('app.progress.consistency_hint')">
        <div class="grid grid-cols-3 gap-3 text-center">
            <div class="rounded-xl bg-brand-50 p-3">
                <div class="flex items-center justify-center gap-1 text-2xl font-extrabold text-brand-700"><x-ui.icon name="flame" /> {{ $s['streak_weeks'] }}</div>
                <div class="text-xs text-slate-600">{{ __('app.progress.streak_weeks') }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="text-2xl font-extrabold text-slate-800">{{ $s['last_28_days'] }}</div>
                <div class="text-xs text-slate-600">{{ __('app.progress.last_28') }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="text-2xl font-extrabold text-slate-800">{{ $s['total'] }}</div>
                <div class="text-xs text-slate-600">{{ __('app.progress.total') }}</div>
            </div>
        </div>

        @php $max = max(1, $s['planned_per_week'], ...array_column($s['weekly'], 'count')); @endphp
        <div class="mt-5 flex h-28 items-end gap-2" dir="ltr" role="img" aria-label="{{ __('app.progress.weekly_chart') }}">
            @foreach ($s['weekly'] as $w)
                <div class="flex flex-1 flex-col items-center gap-1">
                    <span class="text-[11px] font-semibold text-slate-600">{{ $w['count'] }}</span>
                    <div class="w-full rounded-t-md {{ $w['count'] > 0 ? 'bg-brand-500' : 'bg-slate-200' }}"
                         style="height: {{ max(4, (int) round($w['count'] / $max * 80)) }}px"></div>
                    <span class="text-[10px] text-slate-400">{{ $w['week'] }}</span>
                </div>
            @endforeach
        </div>
        @if ($s['planned_per_week'] > 0)
            <p class="mt-2 text-xs text-slate-500">{{ __('app.progress.planned_per_week', ['n' => $s['planned_per_week']]) }}</p>
        @endif
    </x-ui.card>
</div>
