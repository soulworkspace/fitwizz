<div class="space-y-5">
    <x-ui.page-header :title="__('app.coach.dashboard')" :subtitle="__('app.coach.dashboard_subtitle')" />

    <x-ui.alert type="info">{{ __('app.coach.consent_note') }}</x-ui.alert>

    @if ($links->isEmpty())
        <x-ui.empty :title="__('app.coach.no_clients')" icon="user">{{ __('app.coach.no_clients_hint', ['email' => auth()->user()->email, 'code' => $code]) }}</x-ui.empty>
    @else
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($links as $link)
                @php $c = $link->client; @endphp
                <a wire:key="client-{{ $link->id }}" href="{{ route('coach.clients.show', $c) }}" wire:navigate.hover
                   class="block rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 transition hover:ring-brand-300">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-bold text-slate-900">{{ $c->name }}</h3>
                        @if (in_array('screening', $link->scopes, true) && $c->latestScreening)
                            <x-ui.badge :color="$c->latestScreening->risk_level === \App\Enums\RiskLevel::Clear ? 'brand' : 'amber'">{{ $c->latestScreening->risk_level->label() }}</x-ui.badge>
                        @endif
                    </div>
                    <dl class="mt-2 space-y-1 text-xs text-slate-500">
                        @if (in_array('plans', $link->scopes, true))
                            <div>{{ __('app.nav.plan') }}: <span class="font-medium text-slate-700">{{ $c->activePlan ? $c->activePlan->split->label() . ' · ' . $c->activePlan->goal_type->label() : '—' }}</span></div>
                        @endif
                        @if (in_array('logs', $link->scopes, true))
                            <div>{{ __('app.coach.last_workout') }}: <span class="font-medium text-slate-700" dir="ltr">{{ $c->workout_logs_max_performed_on ? \Illuminate\Support\Carbon::parse($c->workout_logs_max_performed_on)->format('Y-m-d') : '—' }}</span></div>
                        @endif
                        <div>{{ __('app.coach.scopes') }}: {{ collect($link->scopes)->map(fn ($s) => __('app.coach_access.scope.' . $s))->implode('، ') }}</div>
                    </dl>
                </a>
            @endforeach
        </div>
    @endif
</div>
