<div>
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-brand-50 to-white">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:py-20">
            <div>
                <x-ui.badge color="brand">{{ __('app.home.badge') }}</x-ui.badge>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-5xl">
                    {{ $ui['hero_title'] ?: __('app.home.hero_title') }}
                </h1>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    {{ $ui['hero_subtitle'] ?: __('app.home.hero_subtitle') }}
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    @auth
                        <x-ui.button :href="route('dashboard')" :navigate="false" class="!px-6 !py-3 text-base">{{ __('app.home.open_app') }}</x-ui.button>
                    @else
                        <x-ui.button :href="route('register')" class="!px-6 !py-3 text-base">{{ __('app.home.cta_start') }}</x-ui.button>
                        <x-ui.button variant="secondary" :href="route('login')" class="!px-6 !py-3 text-base">{{ __('app.auth.login') }}</x-ui.button>
                    @endauth
                </div>
                <p class="mt-4 text-xs text-slate-500">{{ __('app.home.hero_note') }}</p>
            </div>

            {{-- Product preview card --}}
            <div class="relative">
                <div class="absolute -inset-6 -z-10 rounded-[2.5rem] bg-brand-200/40 blur-2xl"></div>
                <div class="rounded-3xl bg-white p-5 shadow-xl ring-1 ring-slate-200">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-900">{{ __('app.home.preview_title') }}</span>
                        <x-ui.badge color="brand">{{ __('enums.risk_level.clear') }}</x-ui.badge>
                    </div>
                    <div class="mt-4 grid grid-cols-7 gap-1.5 text-center text-[11px] font-semibold">
                        @foreach ([1 => 'strength', 2 => 'rest', 3 => 'strength', 4 => 'cardio', 5 => 'strength', 6 => 'cardio', 7 => 'rest'] as $d => $type)
                            <div class="rounded-xl px-1 py-2 {{ $type === 'strength' ? 'bg-brand-600 text-white' : ($type === 'cardio' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-500') }}">
                                {{ __('app.days_short.' . $d) }}
                                <span class="mt-0.5 block text-[9px] font-medium opacity-80">{{ __('enums.day_type.' . $type) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach (['warmup' => '5 min', 'main' => '3 × 8–12', 'cooldown' => '2 × 30s'] as $phase => $dose)
                            <li class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                                <span class="font-medium">{{ __('enums.session_phase.' . $phase) }}</span>
                                <span class="tabular-nums text-slate-500" dir="ltr">{{ $dose }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-xs text-slate-500">{{ __('app.plan.timeline_range', ['min' => 8, 'max' => 16]) }} · {{ __('app.plan.review_every', ['weeks' => 4]) }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <h2 class="text-center text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ __('app.home.features_title') }}</h2>
        <p class="mx-auto mt-2 max-w-2xl text-center text-sm text-slate-500">{{ __('app.home.features_subtitle', ['n' => $exerciseCount, 'p' => $patternCount]) }}</p>

        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['shield', 'safety'], ['calendar', 'plans'], ['flame', 'cardio'], ['dumbbell', 'library'],
                ['chart', 'progress'], ['book', 'nutrition'], ['bell', 'reminders'], ['file', 'report'],
            ] as [$icon, $key])
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <span class="inline-flex rounded-xl bg-brand-50 p-2.5 text-brand-700"><x-ui.icon :name="$icon" class="h-6 w-6" /></span>
                    <h3 class="mt-3 font-bold text-slate-900">{{ __('app.home.features.' . $key . '.title') }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ __('app.home.features.' . $key . '.body') }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- How it works --}}
    <section class="bg-slate-50">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <h2 class="text-center text-2xl font-extrabold text-slate-900">{{ __('app.home.steps_title') }}</h2>
            <ol class="mt-8 grid gap-4 sm:grid-cols-3">
                @foreach ([1, 2, 3] as $n)
                    <li class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-600 font-bold text-white">{{ $n }}</span>
                        <h3 class="mt-3 font-bold">{{ __('app.home.steps.' . $n . '.title') }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ __('app.home.steps.' . $n . '.body') }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Safety + coaches --}}
    <section class="mx-auto grid max-w-6xl gap-4 px-4 py-14 sm:px-6 lg:grid-cols-2">
        <div class="rounded-3xl bg-amber-50 p-6 ring-1 ring-amber-200">
            <h2 class="text-xl font-extrabold text-amber-900">{{ __('app.home.safety_title') }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-amber-900/80">{{ __('app.home.safety_body') }}</p>
            <a href="{{ route('safety') }}" wire:navigate class="mt-4 inline-block text-sm font-bold text-amber-900 underline">{{ __('app.pages.safety') }}</a>
        </div>
        <div class="rounded-3xl bg-sky-50 p-6 ring-1 ring-sky-200">
            <h2 class="text-xl font-extrabold text-sky-900">{{ __('app.home.coach_title') }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-sky-900/80">{{ __('app.home.coach_body') }}</p>
            <a href="{{ route('coach.register') }}" wire:navigate class="mt-4 inline-block text-sm font-bold text-sky-900 underline">{{ __('app.coach.register') }}</a>
        </div>
    </section>
</div>
