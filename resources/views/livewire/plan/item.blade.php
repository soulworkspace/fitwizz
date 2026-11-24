@php
    $ex = $item->exercise;
    $embed = $ex->videoEmbedUrl();
    $file = $ex->videoFileUrl();
    $muscleImg = $ex->muscleImageUrl();
    $howTo = $ex->instructions();
    $mistakes = collect(preg_split('/\R+/u', (string) $ex->commonMistakes()))->map(fn ($l) => trim($l, " \t-•*"))->filter()->values();
    $hasDetails = $embed || $file || $muscleImg || $howTo || $mistakes->isNotEmpty();
@endphp
<li x-data="{ alt: false, open: false, play: false }" class="rounded-xl bg-slate-50 px-3 py-2.5">
    <div class="flex items-start justify-between gap-3">
        <button type="button" class="flex min-w-0 items-start gap-2.5 text-start" x-on:click="open = !open">
            @if ($muscleImg)
                <img src="{{ $muscleImg }}" alt="" loading="lazy" class="h-11 w-11 shrink-0 rounded-lg bg-white object-contain ring-1 ring-slate-200">
            @endif
            <span class="min-w-0">
                <span class="block text-sm font-semibold text-slate-800" x-show="!alt">{{ $ex->name() }}</span>
                @if ($item->substitute)
                    <span class="block text-sm font-semibold text-sky-700" x-show="alt" x-cloak>{{ $item->substitute->name() }}</span>
                @endif
                <span class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-slate-500">
                    <span>{{ collect($ex->primary_muscles)->map(fn ($m) => __('app.muscles.' . $m))->implode('، ') }}</span>
                    @if ($ex->hasVideo())
                        <span class="inline-flex items-center gap-0.5 font-semibold text-brand-700"><x-ui.icon name="play" class="h-3 w-3" />{{ __('pro.exercise.watch_video') }}</span>
                    @endif
                </span>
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

    <div x-show="open" x-collapse x-cloak class="mt-2 space-y-3 border-t border-slate-200 pt-3 text-xs text-slate-600">
        @if ($hasDetails)
            <div class="grid gap-3 sm:grid-cols-5">
                {{-- Demo video: loaded only after tap (no iframe cost for collapsed cards) --}}
                @if ($embed || $file)
                    <div class="sm:col-span-3">
                        <div class="relative aspect-video overflow-hidden rounded-xl bg-ink-950">
                            <template x-if="play">
                                @if ($embed)
                                    <iframe src="{{ $embed }}&autoplay=1" class="absolute inset-0 h-full w-full" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen title="{{ $ex->name() }}"></iframe>
                                @else
                                    <video src="{{ $file }}" class="absolute inset-0 h-full w-full" controls autoplay playsinline preload="metadata"></video>
                                @endif
                            </template>
                            <button type="button" x-show="!play" x-on:click="play = true"
                                    class="group absolute inset-0 flex items-center justify-center bg-gradient-to-br from-ink-900 to-ink-700">
                                @if ($muscleImg)<img src="{{ $muscleImg }}" alt="" class="absolute inset-0 h-full w-full object-contain opacity-25">@endif
                                <span class="relative flex h-14 w-14 items-center justify-center rounded-full bg-brand-500 text-ink-950 shadow-glow transition group-hover:scale-110">
                                    <x-ui.icon name="play" class="h-6 w-6 rtl:-scale-x-100" />
                                </span>
                                <span class="absolute bottom-2 start-3 text-[11px] font-semibold text-white/80">{{ __('pro.exercise.watch_video') }}</span>
                            </button>
                        </div>
                    </div>
                @endif

                @if ($muscleImg)
                    <figure @class(['rounded-xl bg-white p-2 ring-1 ring-slate-200', 'sm:col-span-2' => $embed || $file, 'sm:col-span-5 sm:max-w-xs' => ! ($embed || $file)])>
                        <img src="{{ $muscleImg }}" alt="{{ __('pro.exercise.target_muscle') }}" loading="lazy" class="mx-auto max-h-48 w-full object-contain">
                        <figcaption class="mt-1 text-center text-[11px] font-semibold text-slate-500">
                            {{ __('pro.exercise.target_muscle') }} ·
                            <span class="text-amber-500" dir="ltr" title="{{ __('pro.exercise.difficulty') }}">{{ str_repeat('★', $ex->difficulty) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $ex->difficulty) }}</span></span>
                        </figcaption>
                    </figure>
                @endif
            </div>

            @if ($howTo)
                <div>
                    <p class="mb-1 font-bold text-slate-700">{{ __('pro.exercise.how_to') }}</p>
                    <p class="whitespace-pre-line leading-relaxed">{{ $howTo }}</p>
                </div>
            @endif

            @if ($mistakes->isNotEmpty())
                <div class="rounded-xl bg-red-50 p-2.5 ring-1 ring-red-100">
                    <p class="mb-1 flex items-center gap-1 font-bold text-red-700"><x-ui.icon name="alert" class="h-3.5 w-3.5" />{{ __('pro.exercise.mistakes') }}</p>
                    <ul class="list-disc space-y-0.5 ps-4 text-red-800/90">
                        @foreach ($mistakes as $m)<li>{{ $m }}</li>@endforeach
                    </ul>
                </div>
            @endif
        @endif

        @if ($ex->cuesFor())
            <ul class="list-disc space-y-0.5 ps-4">
                @foreach ($ex->cuesFor() as $cue)
                    <li>{{ $cue }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($item->substitute)
        <button type="button" x-on:click="alt = !alt" class="mt-1.5 inline-flex items-center gap-1 text-xs font-semibold text-sky-700 hover:underline">
            <x-ui.icon name="swap" class="h-3.5 w-3.5" />
            <span x-show="!alt">{{ __('app.plan.show_substitute') }}</span>
            <span x-show="alt" x-cloak>{{ __('app.plan.show_original') }}</span>
        </button>
    @endif
</li>
