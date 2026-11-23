<div>
    {{-- ============ HERO ============ --}}
    <section class="relative isolate overflow-hidden bg-ink-950 text-white">
        <div class="bg-grid mask-fade-b absolute inset-0 -z-10"></div>
        <div class="absolute -top-40 start-1/2 -z-10 h-[38rem] w-[38rem] -translate-x-1/2 rounded-full bg-brand-500/10 blur-3xl rtl:translate-x-1/2"></div>

        <div class="mx-auto grid max-w-7xl items-center gap-14 px-4 pb-20 pt-14 sm:px-6 md:pt-20 lg:grid-cols-[1.15fr_1fr] lg:gap-10 lg:px-8 lg:pb-28 lg:pt-24">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-2.5 rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-brand-200 backdrop-blur">
                    <span class="h-2 w-2 animate-pulsedot rounded-full bg-brand-400"></span>
                    {{ __('app.home.eyebrow') }}
                </span>

                <h1 class="mt-7 text-mega text-white">
                    @if ($ui['hero_title'])
                        {{ $ui['hero_title'] }}
                    @else
                        @php [$l1, $l2, $l3] = __('app.home.hero_display'); @endphp
                        <span class="block">{{ $l1 }}</span>
                        <span class="block bg-gradient-to-r from-brand-200 via-brand-300 to-brand-400 bg-clip-text text-transparent rtl:bg-gradient-to-l">{{ $l2 }}</span>
                        <span class="block">{{ $l3 }}</span>
                    @endif
                </h1>

                <p class="mt-7 max-w-xl text-base leading-relaxed text-ink-300 sm:text-lg">
                    {{ $ui['hero_subtitle'] ?: __('app.home.hero_subtitle') }}
                </p>

                <div class="mt-9 flex flex-wrap gap-3">
                    @auth
                        <x-ui.button :href="route('dashboard')" :navigate="false" size="lg">{{ __('app.home.open_app') }}</x-ui.button>
                    @else
                        <x-ui.button :href="route('register')" size="lg">
                            {{ __('app.home.cta_start') }} <x-ui.icon name="play" class="h-4 w-4 rtl:-scale-x-100" />
                        </x-ui.button>
                        <x-ui.button variant="outline-light" :href="route('login')" size="lg">{{ __('app.auth.login') }}</x-ui.button>
                    @endauth
                </div>
                <p class="mt-4 text-xs text-ink-400">{{ __('app.home.hero_note') }}</p>

                <dl class="mt-12 grid max-w-xl grid-cols-2 gap-px overflow-hidden rounded-2xl border border-white/10 bg-white/10 sm:grid-cols-4">
                    @foreach ([[$exerciseCount, 'exercises'], [$patternCount, 'patterns'], [7, 'days'], [3, 'minutes']] as [$n, $k])
                        <div class="bg-ink-950/90 px-4 py-4">
                            <dt class="sr-only">{{ __('app.home.stats.' . $k) }}</dt>
                            <dd class="font-display text-4xl font-extrabold tabular-nums leading-none text-white"><span class="num">{{ $n }}</span><span class="text-brand-400">+</span></dd>
                            <dd class="mt-2 text-xs leading-snug text-ink-400">{{ __('app.home.stats.' . $k) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- Visual + floating session card --}}
            <div class="relative mx-auto w-full max-w-md lg:max-w-none">
                <x-fit.visual name="hero" aspect="aspect-[4/5]" eager class="rounded-[2rem] ring-1 ring-white/10 shadow-2xl">
                    <div class="absolute inset-x-0 top-0 flex items-center justify-between p-5">
                        <span class="rounded-full bg-ink-950/70 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-brand-300 ring-1 ring-white/10 backdrop-blur">FITWISE</span>
                        <x-ui.badge color="brand">{{ __('enums.risk_level.clear') }}</x-ui.badge>
                    </div>
                </x-fit.visual>

                <div class="absolute -bottom-8 start-4 end-4 animate-floaty rounded-3xl border border-white/10 bg-ink-900/85 p-5 shadow-2xl backdrop-blur-xl sm:start-8 sm:end-auto sm:w-80">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-widest text-brand-300">{{ __('app.home.session.title') }}</div>
                            <div class="mt-1 font-semibold text-white">{{ __('app.home.session.focus') }}</div>
                        </div>
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-brand-500 text-ink-950"><x-ui.icon name="dumbbell" class="h-6 w-6" /></span>
                    </div>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach (['warmup' => '5 min', 'main' => '3 × 8–12', 'cooldown' => '2 × 30s'] as $phase => $dose)
                            <li class="flex items-center justify-between rounded-xl bg-white/5 px-3 py-2">
                                <span class="text-ink-100">{{ __('enums.session_phase.' . $phase) }}</span>
                                <span class="num text-brand-200">{{ $dose }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-4 grid grid-cols-7 gap-1">
                        @foreach ([1 => 'strength', 2 => 'rest', 3 => 'strength', 4 => 'cardio', 5 => 'strength', 6 => 'cardio', 7 => 'rest'] as $d => $type)
                            <div title="{{ __('enums.day_type.' . $type) }}" @class([
                                'rounded-lg py-1.5 text-center text-[10px] font-bold',
                                'bg-brand-500 text-ink-950' => $type === 'strength',
                                'bg-sky-400/20 text-sky-200' => $type === 'cardio',
                                'bg-white/5 text-ink-400' => $type === 'rest',
                            ])>{{ __('app.days_short.' . $d) }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ MARQUEE ============ --}}
    <div class="relative overflow-hidden border-y border-brand-200/70 bg-brand-50 py-4 text-brand-800" aria-hidden="true">
        <div dir="ltr" class="flex w-max animate-marquee gap-10 whitespace-nowrap">
            @foreach (range(1, 2) as $_)
                @foreach (__('app.home.marquee') as $word)
                    <span class="caps flex items-center gap-10 font-display text-2xl font-extrabold sm:text-3xl">{{ $word }} <span class="text-brand-300">✦</span></span>
                @endforeach
            @endforeach
        </div>
    </div>

    {{-- ============ PROGRAMS ============ --}}
    <section class="bg-ink-50">
        <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 md:py-28 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <x-ui.eyebrow>{{ __('app.home.programs_eyebrow') }}</x-ui.eyebrow>
                    <h2 class="mt-4 font-display text-h1 font-extrabold text-ink-950">{{ __('app.home.programs_title') }}</h2>
                </div>
                <p class="max-w-sm text-sm leading-relaxed text-ink-500">{{ __('app.home.features_subtitle', ['n' => $exerciseCount, 'p' => $patternCount]) }}</p>
            </div>

            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (['strength', 'cardio', 'mobility', 'recovery'] as $i => $key)
                    <article class="group relative overflow-hidden rounded-3xl bg-ink-950 text-white shadow-lift ring-1 ring-ink-900 transition duration-300 hover:-translate-y-1 hover:shadow-glow">
                        <x-fit.visual :name="$key" aspect="aspect-[4/5]" class="transition duration-500 group-hover:scale-[1.03]" />
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink-950 via-ink-950/90 to-transparent p-6 pt-16">
                            <span class="font-display text-sm font-bold tabular-nums text-brand-400"><span class="num">0{{ $i + 1 }}</span></span>
                            <h3 class="mt-1 font-display text-2xl font-extrabold">{{ __('app.home.programs.' . $key . '.title') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-ink-300">{{ __('app.home.programs.' . $key . '.body') }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ FEATURES (bento) ============ --}}
    <section id="features" class="bg-white/70">
        <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 md:py-28 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <x-ui.eyebrow class="justify-center">{{ __('app.home.features_eyebrow') }}</x-ui.eyebrow>
                <h2 class="mt-4 font-display text-h1 font-extrabold text-ink-950">{{ __('app.home.features_title') }}</h2>
            </div>

            <div class="mt-14 grid auto-rows-fr gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['shield', 'safety', true], ['calendar', 'plans', true], ['flame', 'cardio', false], ['dumbbell', 'library', false],
                    ['chart', 'progress', false], ['book', 'nutrition', false], ['bell', 'reminders', 'wide'], ['file', 'report', 'wide'],
                ] as [$icon, $key, $size])
                    @php $big = $size === true; @endphp
                    <div @class([
                        'group relative overflow-hidden rounded-3xl p-6 ring-1 transition duration-300 hover:-translate-y-0.5',
                        'bg-ink-950 text-white ring-ink-900 sm:col-span-2 lg:col-span-2' => $big,
                        'bg-ink-50 text-ink-950 ring-ink-100 hover:bg-white hover:shadow-lift' => ! $big,
                        'sm:col-span-1 lg:col-span-2' => $size === 'wide',
                    ])>
                        @if ($big)<div class="bg-stripes absolute inset-y-0 end-0 w-1/2 opacity-60"></div>@endif
                        <span @class([
                            'relative inline-flex rounded-2xl p-3',
                            'bg-brand-500 text-ink-950' => $big,
                            'bg-white text-brand-700 ring-1 ring-ink-100' => ! $big,
                        ])><x-ui.icon :name="$icon" class="h-6 w-6" /></span>
                        <h3 @class(['relative mt-5 font-display font-extrabold', 'text-2xl sm:text-3xl' => $big, 'text-xl' => ! $big])>{{ __('app.home.features.' . $key . '.title') }}</h3>
                        <p @class(['relative mt-2 text-sm leading-relaxed', 'max-w-md text-ink-300' => $big, 'text-ink-500' => ! $big])>{{ __('app.home.features.' . $key . '.body') }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ HOW IT WORKS ============ --}}
    <section class="relative isolate overflow-hidden bg-sand-50 text-ink-900">
        <div class="bg-grid-dark absolute inset-0 -z-10 opacity-60"></div>
        <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 md:py-28 lg:px-8">
            <x-ui.eyebrow>{{ __('app.home.steps_eyebrow') }}</x-ui.eyebrow>
            <h2 class="mt-4 max-w-2xl font-display text-h1 font-extrabold">{{ __('app.home.steps_title') }}</h2>

            <ol class="relative mt-14 grid gap-10 md:grid-cols-3 md:gap-6">
                <div class="absolute inset-x-0 top-10 hidden h-px bg-gradient-to-r from-transparent via-sand-200 to-transparent md:block"></div>
                @foreach ([1, 2, 3] as $n)
                    <li class="relative">
                        <span class="text-outline font-display text-7xl font-extrabold leading-none sm:text-8xl"><span class="num">0{{ $n }}</span></span>
                        <h3 class="mt-5 font-display text-2xl font-extrabold">{{ __('app.home.steps.' . $n . '.title') }}</h3>
                        <p class="mt-2 max-w-sm text-sm leading-relaxed text-ink-600">{{ __('app.home.steps.' . $n . '.body') }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ============ SAFETY + COACHES ============ --}}
    <section class="bg-white">
        <div class="mx-auto grid max-w-7xl gap-5 px-4 py-20 sm:px-6 md:py-28 lg:grid-cols-2 lg:px-8">
            <div class="flex flex-col justify-between rounded-[2rem] bg-sand-100 p-8 ring-1 ring-sand-200 sm:p-10">
                <div>
                    <span class="inline-flex rounded-2xl bg-white p-3 text-sand-700 ring-1 ring-sand-200"><x-ui.icon name="shield" class="h-7 w-7" /></span>
                    <h2 class="mt-6 font-display text-h2 font-extrabold text-ink-950">{{ __('app.home.safety_title') }}</h2>
                    <p class="mt-3 max-w-lg leading-relaxed text-ink-600">{{ __('app.home.safety_body') }}</p>
                </div>
                <a href="{{ route('safety') }}" wire:navigate class="mt-8 inline-flex items-center gap-2 self-start font-bold text-sand-800 hover:gap-3 transition-all">
                    {{ __('app.pages.safety') }} <span aria-hidden="true" class="rtl:-scale-x-100">→</span>
                </a>
            </div>

            <div class="relative isolate overflow-hidden rounded-[2rem] bg-ink-950 text-white ring-1 ring-ink-900">
                <div class="absolute inset-0 -z-10 opacity-70"><x-fit.visual name="coach" aspect="h-full" /></div>
                <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink-950 via-ink-950/80 to-ink-950/30 rtl:bg-gradient-to-t"></div>
                <div class="flex h-full min-h-[22rem] flex-col justify-end p-8 sm:p-10">
                    <x-ui.eyebrow tone="dark">{{ __('app.home.coach_eyebrow') }}</x-ui.eyebrow>
                    <h2 class="mt-4 font-display text-h2 font-extrabold">{{ __('app.home.coach_title') }}</h2>
                    <p class="mt-3 max-w-lg leading-relaxed text-ink-300">{{ __('app.home.coach_body') }}</p>
                    <div class="mt-7"><x-ui.button variant="light" :href="route('coach.register')">{{ __('app.coach.register') }}</x-ui.button></div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ FINAL CTA ============ --}}
    <section class="relative isolate overflow-hidden bg-gradient-to-br from-brand-700 to-ink-900 text-white rtl:bg-gradient-to-bl">
        <div class="bg-stripes absolute inset-0 -z-10 opacity-50"></div>
        <div class="absolute -bottom-32 end-0 -z-10 h-96 w-96 rounded-full bg-brand-400/20 blur-3xl"></div>
        <div class="mx-auto flex max-w-7xl flex-col items-start gap-8 px-4 py-20 sm:px-6 md:py-24 lg:flex-row lg:items-center lg:justify-between lg:px-8">
            <div class="max-w-3xl">
                <h2 class="text-mega ![font-size:clamp(2.25rem,1.4rem+3.6vw,4.5rem)]">{{ __('app.home.final_title') }}</h2>
                <p class="mt-5 max-w-xl text-lg leading-relaxed text-brand-100/90">{{ __('app.home.final_body') }}</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-3">
                @auth
                    <x-ui.button variant="dark" :href="route('dashboard')" :navigate="false" size="lg">{{ __('app.home.open_app') }}</x-ui.button>
                @else
                    <x-ui.button variant="dark" :href="route('register')" size="lg">{{ __('app.home.cta_start') }}</x-ui.button>
                    <x-ui.button variant="outline-light" :href="route('login')" size="lg">{{ __('app.auth.login') }}</x-ui.button>
                @endauth
            </div>
        </div>
    </section>
</div>
