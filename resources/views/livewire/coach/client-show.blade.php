<div class="space-y-5">
    <x-ui.page-header :title="$client->name" :subtitle="__('app.coach.read_only')">
        <x-ui.button :href="route('coach.chat', $client)"><x-ui.icon name="chat" class="h-4 w-4" /> {{ __('pro.chat.message_client') }}</x-ui.button>
        <x-ui.button variant="secondary" :href="route('coach.dashboard')">{{ __('app.actions.back') }}</x-ui.button>
    </x-ui.page-header>

    @if (in_array('screening', $scopes, true) && $client->latestScreening)
        <x-ui.card :title="__('app.nav.safety')">
            <x-ui.badge :color="$client->latestScreening->risk_level === \App\Enums\RiskLevel::Clear ? 'brand' : 'amber'">{{ $client->latestScreening->risk_level->label() }}</x-ui.badge>
            @if ($client->latestScreening->flags)
                <ul class="mt-2 list-disc space-y-0.5 ps-5 text-sm text-slate-600">
                    @foreach ($client->latestScreening->flags as $flag)<li>{{ __('safety.flags.' . $flag) }}</li>@endforeach
                </ul>
            @endif
        </x-ui.card>
    @endif

    @if (in_array('plans', $scopes, true))
        <x-ui.card :title="__('app.nav.plan')" :subtitle="$plan ? $plan->split->label() . ' · ' . __('app.plan.review_on') . ' ' . $plan->review_on->format('Y-m-d') : null">
            @if (! $plan)
                <p class="text-sm text-slate-500">{{ __('app.plan.none') }}</p>
            @else
                <div class="space-y-4">
                    @foreach ($plan->days as $d)
                        <div wire:key="cd-{{ $d->id }}">
                            <h3 class="mb-2 text-sm font-bold text-slate-800">{{ __('app.days.' . $d->day_of_week) }} — {{ $d->type->label() }}@if ($d->focus) ({{ __('app.focus.' . $d->focus) }})@endif</h3>
                            @if ($d->items->isNotEmpty())
                                <ul class="space-y-2">
                                    @foreach ($d->items as $item)
                                        @include('livewire.plan.item', ['item' => $item])
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @endif

    @if (in_array('logs', $scopes, true))
        <x-ui.card :title="__('app.progress.history')">
            @forelse ($logs as $log)
                <div wire:key="cl-{{ $log->id }}" class="flex items-center justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                    <span><span dir="ltr">{{ $log->performed_on->format('Y-m-d') }}</span>@if ($log->planDay?->focus) · {{ __('app.focus.' . $log->planDay->focus) }}@endif</span>
                    <span class="flex items-center gap-2 text-xs text-slate-500">
                        {{ trans_choice('app.progress.sets_count', $log->sets_count, ['count' => $log->sets_count]) }}
                        @if ($log->rpe) · RPE {{ $log->rpe }} @endif
                        @if ($log->pain_reported)<x-ui.badge color="red">{{ __('app.progress.pain') }}</x-ui.badge>@endif
                    </span>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('app.progress.no_history') }}</p>
            @endforelse
        </x-ui.card>
    @endif

    @if (in_array('progress', $scopes, true))
        <x-ui.card :title="__('app.progress.records')">
            @forelse ($records as $r)
                <div wire:key="cr-{{ $r->id }}" class="flex justify-between border-b border-slate-100 py-2 text-sm last:border-0">
                    <span>{{ $r->exercise->name() }} · <span class="text-xs text-slate-500">{{ $r->metric->label() }}</span></span>
                    <span class="font-bold tabular-nums text-brand-700" dir="ltr">{{ rtrim(rtrim(number_format($r->value, 2, '.', ''), '0'), '.') }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('app.progress.no_records') }}</p>
            @endforelse
        </x-ui.card>
    @endif
</div>
