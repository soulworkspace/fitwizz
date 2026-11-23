<div class="space-y-5">
    <x-ui.page-header :title="__('app.dashboard.hello', ['name' => $user->name])" :subtitle="$user->primaryGoal?->type->label()" />

    {{-- Safety status --}}
    @if ($screeningState === 'referral')
        <x-ui.alert type="error">
            <p class="font-semibold">{{ __('safety.gate.referral_required') }}</p>
            <p class="mt-1">{{ __('safety.referral_help') }}</p>
        </x-ui.alert>
    @elseif ($screeningState !== 'ok')
        <x-ui.alert type="warning">
            {{ __('safety.gate.screening_' . $screeningState) }}
            <a href="{{ route('member.safety') }}" wire:navigate class="font-semibold underline">{{ __('app.safety.rescreen_now') }}</a>
        </x-ui.alert>
    @endif

    @if ($plan?->status === \App\Enums\PlanStatus::Suspended)
        <x-ui.alert type="warning">{{ __('app.safety.plan_suspended') }}
            <a href="{{ route('member.plan') }}" wire:navigate class="font-semibold underline">{{ __('app.nav.plan') }}</a>
        </x-ui.alert>
    @elseif ($plan?->isReviewDue())
        <x-ui.alert type="info">{{ __('app.plan.review_due') }}
            <a href="{{ route('member.plan') }}" wire:navigate class="font-semibold underline">{{ __('app.plan.regenerate') }}</a>
        </x-ui.alert>
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        {{-- Today --}}
        <x-ui.card class="lg:col-span-2" :title="__('app.dashboard.today')" :subtitle="__('app.days.' . now($user->profile?->timezone ?? 'UTC')->dayOfWeekIso)">
            @if (! $plan)
                <x-ui.empty :title="__('app.plan.none')" icon="calendar">
                    @if ($screeningState === 'ok')
                        <x-ui.button :href="route('member.plan')" class="mt-3">{{ __('app.plan.create') }}</x-ui.button>
                    @endif
                </x-ui.empty>
            @elseif (! $today)
                <x-ui.empty :title="__('app.dashboard.no_session')" icon="calendar" />
            @else
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge color="brand">{{ $today->type->label() }}</x-ui.badge>
                    @if ($today->focus)<x-ui.badge>{{ __('app.focus.' . $today->focus) }}</x-ui.badge>@endif
                    @if ($today->target_minutes)<x-ui.badge color="blue">{{ __('app.prefs.minutes', ['n' => $today->target_minutes]) }}</x-ui.badge>@endif
                </div>

                @if ($today->items->isEmpty())
                    <p class="mt-4 text-sm text-slate-600">{{ __('app.dashboard.rest_text') }}</p>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($today->items->where('phase', \App\Enums\SessionPhase::Main)->merge($today->items->where('phase', \App\Enums\SessionPhase::Cardio)) as $item)
                            <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                <span class="font-medium text-slate-800">{{ $item->exercise->name() }}</span>
                                <span class="shrink-0 tabular-nums text-slate-500" dir="ltr">{{ $item->prescriptionLabel() }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($loggedToday)
                            <x-ui.badge color="brand"><x-ui.icon name="check" class="h-4 w-4" /> {{ __('app.dashboard.done_today') }}</x-ui.badge>
                        @elseif (in_array($today->type, [\App\Enums\DayType::Strength, \App\Enums\DayType::Cardio], true))
                            <x-ui.button :href="route('member.workout.log', $today)"><x-ui.icon name="play" class="h-4 w-4" /> {{ __('app.dashboard.start') }}</x-ui.button>
                        @endif
                        <x-ui.button variant="secondary" :href="route('member.plan')">{{ __('app.dashboard.full_plan') }}</x-ui.button>
                    </div>
                @endif
            @endif
        </x-ui.card>

        {{-- Notifications --}}
        <x-ui.card :title="__('app.dashboard.reminders')" wire:poll.60s.visible>
            @if ($notifications->isNotEmpty())
                <x-slot:actions>
                    <button type="button" wire:click="markAllRead" class="text-xs font-semibold text-brand-700 hover:underline">{{ __('app.dashboard.mark_all') }}</button>
                </x-slot:actions>
            @endif
            @forelse ($notifications as $n)
                <div wire:key="n-{{ $n->id }}" class="mb-2 flex items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm">
                    <span>{{ __('app.reminder_text.' . ($n->data['type'] ?? 'movement')) }}
                        <span class="block text-xs text-slate-400">{{ $n->created_at->diffForHumans() }}</span></span>
                    <button type="button" wire:click="markRead('{{ $n->id }}')" class="text-slate-400 hover:text-brand-600" aria-label="{{ __('app.dashboard.mark_read') }}">
                        <x-ui.icon name="check" />
                    </button>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('app.dashboard.no_reminders') }}</p>
                <a href="{{ route('member.reminders') }}" wire:navigate class="mt-2 inline-block text-sm font-semibold text-brand-700 hover:underline">{{ __('app.reminders.manage') }}</a>
            @endforelse
        </x-ui.card>
    </div>

    {{-- Heavy widget, loaded after first paint --}}
    <livewire:widgets.consistency lazy />

    <div class="grid gap-3 sm:grid-cols-3">
        @foreach ([['member.learn', 'book', 'app.nav.learn'], ['member.reports', 'file', 'app.nav.reports'], ['member.exercises', 'dumbbell', 'app.nav.exercises']] as [$route, $icon, $label])
            <a href="{{ route($route) }}" wire:navigate.hover class="flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-semibold text-slate-700 shadow-sm ring-1 ring-slate-200 hover:ring-brand-300">
                <span class="rounded-xl bg-brand-50 p-2 text-brand-700"><x-ui.icon :name="$icon" /></span>
                {{ __($label) }}
            </a>
        @endforeach
    </div>
</div>
