@php
    $guide = [
        'intro' => __('ai.scan.voice.intro'),
        'front' => __('ai.scan.voice.front'),
        'side' => __('ai.scan.voice.side'),
        'back' => __('ai.scan.voice.back'),
        'countdown' => __('ai.scan.voice.countdown'),
        'captured' => __('ai.scan.voice.captured'),
        'ready' => __('ai.scan.voice.ready'),
        'analyzing' => __('ai.scan.voice.analyzing'),
    ];
    $trendColor = ['improved' => 'brand', 'stable' => 'blue', 'regressed' => 'amber', 'first_scan' => 'slate', 'unclear' => 'slate'];
@endphp
<div class="space-y-5">
    <x-ui.page-header :title="__('ai.scan.title')" :subtitle="__('ai.scan.subtitle')">
        @if ($result)
            <x-ui.button variant="secondary" wire:click="newScan"><x-ui.icon name="camera" class="h-4 w-4" /> {{ __('ai.scan.new') }}</x-ui.button>
        @endif
    </x-ui.page-header>

    @if ($isMinor)
        <x-ui.alert type="warning">{{ __('ai.errors.minor_scan') }}</x-ui.alert>
    @elseif (! $configured)
        <x-ui.alert type="warning">{{ __('ai.errors.not_configured') }}</x-ui.alert>
    @endif

    {{-- ================================================================ RESULT --}}
    @if ($result)
        @php $a = $result->ai_analysis_json ?? []; @endphp
        <x-ui.card>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge :color="$result->status === 'analyzed' ? 'brand' : 'red'">{{ __('ai.scan.status.' . $result->status) }}</x-ui.badge>
                @if (! empty($a['progress_trend']))
                    <x-ui.badge :color="$trendColor[$a['progress_trend']] ?? 'slate'">{{ __('ai.scan.trend.' . $a['progress_trend']) }}</x-ui.badge>
                @endif
                <span class="text-xs text-ink-500" dir="ltr">{{ $result->scanned_at->format('Y-m-d H:i') }}</span>
            </div>

            {{-- Side-by-side comparison --}}
            <div class="mt-4 grid gap-4 {{ $previous ? 'md:grid-cols-2' : '' }}">
                @foreach (array_filter(['now' => $result, 'before' => $previous]) as $label => $s)
                    <div>
                        <p class="mb-2 text-xs font-bold uppercase tracking-wide text-ink-500">
                            {{ __('ai.scan.' . $label) }} · <span dir="ltr">{{ $s->scanned_at->format('d/m/Y') }}</span>
                            @if ($s->weight_kg) · <span dir="ltr">{{ $s->weight_kg }} kg</span>@endif
                        </p>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (\App\Models\BodyScan::VIEWS as $v)
                                @if ($url = $s->imageUrl($v))
                                    <a href="{{ $url }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl bg-ink-100">
                                        <img src="{{ $url }}" alt="{{ __('ai.scan.views.' . $v) }}" loading="lazy" class="aspect-[3/4] w-full object-cover">
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($result->ai_feedback_text)
                <p class="mt-5 whitespace-pre-line rounded-2xl bg-brand-50 p-4 text-sm leading-relaxed text-ink-800 ring-1 ring-brand-100" dir="auto">{{ $result->ai_feedback_text }}</p>
            @endif

            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                @if ($result->body_fat_pct_estimate)
                    <div class="rounded-2xl bg-ink-50 p-3">
                        <dt class="text-xs text-ink-500">{{ __('ai.scan.body_fat') }}</dt>
                        <dd class="font-display text-2xl font-extrabold text-ink-950" dir="ltr">≈ {{ $result->body_fat_pct_estimate }}%</dd>
                        @if (! empty($a['body_fat_range']))<dd class="text-[11px] text-ink-500" dir="ltr">{{ $a['body_fat_range'] }}</dd>@endif
                    </div>
                @endif
                @if ($result->recommended_calories)
                    <div class="rounded-2xl bg-ink-50 p-3">
                        <dt class="text-xs text-ink-500">{{ __('ai.scan.new_target') }}</dt>
                        <dd class="font-display text-2xl font-extrabold text-ink-950" dir="ltr">{{ $result->recommended_calories }} kcal</dd>
                        <dd class="text-[11px] text-brand-700">{{ __('ai.scan.target_applied') }}</dd>
                    </div>
                @endif
                @if (! empty($a['muscle_symmetry']))
                    <div class="rounded-2xl bg-ink-50 p-3 sm:col-span-2"><dt class="text-xs text-ink-500">{{ __('ai.scan.symmetry') }}</dt><dd class="mt-1 text-ink-800" dir="auto">{{ $a['muscle_symmetry'] }}</dd></div>
                @endif
                @if (! empty($a['changes_vs_previous']))
                    <div class="rounded-2xl bg-ink-50 p-3 sm:col-span-2 lg:col-span-4"><dt class="text-xs text-ink-500">{{ __('ai.scan.changes') }}</dt><dd class="mt-1 text-ink-800" dir="auto">{{ $a['changes_vs_previous'] }}</dd></div>
                @endif
            </dl>

            <div class="mt-5 grid gap-4 md:grid-cols-3">
                @foreach (['strengths' => 'brand', 'focus_areas' => 'amber', 'training_focus' => 'blue'] as $key => $color)
                    @if (! empty($a[$key]))
                        <div>
                            <p class="mb-1.5 text-xs font-bold uppercase tracking-wide text-ink-500">{{ __('ai.scan.' . $key) }}</p>
                            <ul class="space-y-1 text-sm text-ink-700">
                                @foreach ((array) $a[$key] as $line)<li class="flex gap-1.5" dir="auto"><span class="text-{{ $color === 'brand' ? 'brand-600' : ($color === 'amber' ? 'amber-500' : 'sky-500') }}">•</span>{{ $line }}</li>@endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </div>

            @if ($result->status !== 'analyzed' && ! empty($a['quality_issues']))
                <x-ui.alert type="warning" class="mt-4">{{ implode(' · ', (array) $a['quality_issues']) }}</x-ui.alert>
            @endif
            <p class="mt-4 text-[11px] text-ink-400">{{ __('ai.scan.disclaimer') }}</p>
        </x-ui.card>

    {{-- ================================================================ CAPTURE --}}
    @elseif (! $isMinor)
        @if (! $canScan)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl bg-gradient-to-br from-ink-950 to-ink-800 p-5 text-white">
                <p class="text-sm">{{ __('ai.errors.scan_limit') }}</p>
                <x-ui.button :href="route('member.upgrade', ['feature' => 'biometric_analytics'])">{{ __('pro.upgrade.go_pro') }}</x-ui.button>
            </div>
        @else
            <div x-data="fitwizzBodyScan({ views: ['front', 'side', 'back'], guide: @js($guide), lang: @js(app()->getLocale()) })"
                 class="grid gap-5 lg:grid-cols-5">

                {{-- Camera --}}
                <div class="lg:col-span-3">
                    <div class="relative overflow-hidden rounded-3xl bg-ink-950" style="aspect-ratio: 3/4; max-height: 70vh;" wire:ignore>
                        <video x-ref="video" playsinline muted class="h-full w-full object-cover" :class="facing === 'user' ? '-scale-x-100' : ''"></video>

                        {{-- Pose silhouette guide --}}
                        <svg x-show="stream" viewBox="0 0 100 140" class="pointer-events-none absolute inset-0 m-auto h-[88%] text-white/35" fill="none" stroke="currentColor" stroke-width="0.8" stroke-dasharray="2 2">
                            <circle cx="50" cy="14" r="8" />
                            <path x-show="view !== 'side'" d="M50 22v40M34 30h32M34 30l-8 30M66 30l8 30M42 62h16M42 62l-4 70M58 62l4 70" />
                            <path x-show="view === 'side'" x-cloak d="M50 22v40M50 30l3 28M46 62h8M47 62l-1 70M53 62l1 70" />
                        </svg>

                        <div x-show="!stream" class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-6 text-center text-white">
                            <x-ui.icon name="camera" class="h-12 w-12 text-brand-400" />
                            <p class="text-sm text-ink-300">{{ __('ai.scan.camera_hint') }}</p>
                            <x-ui.button x-on:click="startCamera()">{{ __('ai.scan.start_camera') }}</x-ui.button>
                            <p x-show="cameraError" x-cloak class="text-xs text-amber-300">{{ __('ai.scan.camera_error') }}</p>
                        </div>

                        <div x-show="countdown > 0" x-cloak class="absolute inset-0 flex items-center justify-center bg-black/20">
                            <span class="font-display text-8xl font-extrabold text-white drop-shadow-lg" x-text="countdown"></span>
                        </div>

                        <div x-show="stream" x-cloak class="absolute inset-x-0 top-0 flex items-center justify-between gap-2 bg-gradient-to-b from-black/60 to-transparent p-3 text-white">
                            <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-bold backdrop-blur"
                                  x-text="@js(['front' => __('ai.scan.views.front'), 'side' => __('ai.scan.views.side'), 'back' => __('ai.scan.views.back')])[view]"></span>
                            <div class="flex gap-1.5">
                                <button type="button" x-on:click="voice = !voice" class="rounded-full bg-white/15 p-2 backdrop-blur">
                                    <x-ui.icon name="volume" class="h-4 w-4" x-show="voice" /><x-ui.icon name="mute" class="h-4 w-4" x-show="!voice" x-cloak />
                                </button>
                                <button type="button" x-on:click="flip()" class="rounded-full bg-white/15 p-2 backdrop-blur"><x-ui.icon name="swap" class="h-4 w-4" /></button>
                            </div>
                        </div>

                        <div x-show="stream" x-cloak class="absolute inset-x-0 bottom-0 flex items-center justify-center gap-3 bg-gradient-to-t from-black/70 to-transparent p-4">
                            <select x-model.number="delay" class="rounded-xl border-0 bg-white/15 py-1.5 text-xs font-bold text-white backdrop-blur">
                                <option value="5" class="text-ink-900">5s</option><option value="10" class="text-ink-900">10s</option><option value="15" class="text-ink-900">15s</option>
                            </select>
                            <button type="button" x-on:click="shoot()" :disabled="countdown > 0 || uploading"
                                    class="flex h-16 w-16 items-center justify-center rounded-full bg-white ring-4 ring-white/40 transition active:scale-95 disabled:opacity-60">
                                <span class="h-12 w-12 rounded-full bg-brand-500"></span>
                            </button>
                            <label class="cursor-pointer rounded-xl bg-white/15 px-3 py-1.5 text-xs font-bold text-white backdrop-blur">
                                {{ __('ai.scan.upload') }}
                                <input type="file" accept="image/*" class="sr-only" x-on:change="pick($event)">
                            </label>
                        </div>
                    </div>
                    <p x-show="stream" x-cloak class="mt-2 text-sm text-ink-600" x-text="guide[view]"></p>
                </div>

                {{-- Steps + submit --}}
                <div class="space-y-4 lg:col-span-2">
                    <x-ui.card :title="__('ai.scan.steps')">
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="(v, i) in views" :key="v">
                                <button type="button" x-on:click="go(i)"
                                        class="relative overflow-hidden rounded-2xl ring-2 transition" :class="step === i ? 'ring-brand-500' : 'ring-ink-100'">
                                    <div class="aspect-[3/4] bg-ink-50">
                                        <img x-show="previews[v]" :src="previews[v]" class="h-full w-full object-cover" alt="">
                                    </div>
                                    <span class="absolute inset-x-0 bottom-0 bg-white/90 py-1 text-center text-[11px] font-bold text-ink-700"
                                          x-text="@js(['front' => __('ai.scan.views.front'), 'side' => __('ai.scan.views.side'), 'back' => __('ai.scan.views.back')])[v] + (v === 'back' ? ' (' + @js(__('ai.scan.optional')) + ')' : '')"></span>
                                    <span x-show="uploading === v" class="absolute inset-0 grid place-items-center bg-white/70 text-xs font-bold text-ink-700">…</span>
                                    <span x-show="previews[v] && uploading !== v" class="absolute end-1 top-1 rounded-full bg-brand-500 px-1.5 text-[10px] font-bold text-ink-950">✓</span>
                                </button>
                            </template>
                        </div>
                        @foreach (['front', 'side', 'back'] as $f)
                            @error($f)<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                        @endforeach

                        <ul class="mt-4 space-y-1.5 text-xs text-ink-600">
                            @foreach ((array) __('ai.scan.tips') as $tip)<li class="flex gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 shrink-0 text-brand-600" />{{ $tip }}</li>@endforeach
                        </ul>
                    </x-ui.card>

                    <x-ui.card>
                        <x-ui.input :label="__('ai.scan.weight')" model="weight" type="number" step="0.1" min="25" max="350" inputmode="decimal" dir="ltr" />
                        <label class="mt-3 flex items-start gap-2 text-xs text-ink-600">
                            <input type="checkbox" wire:model="consent" class="mt-0.5 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                            <span>{{ __('ai.scan.consent') }}</span>
                        </label>
                        @error('consent')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                        <x-ui.button class="mt-4 w-full" size="lg" x-on:click="analyze()" ::disabled="!done || uploading" wire:loading.attr="disabled" wire:target="analyze">
                            <span wire:loading.remove wire:target="analyze"><x-ui.icon name="sparkles" class="inline h-4 w-4" /> {{ __('ai.scan.analyze') }}</span>
                            <span wire:loading wire:target="analyze">{{ __('ai.scan.analyzing') }}</span>
                        </x-ui.button>
                    </x-ui.card>
                </div>
            </div>
        @endif
    @endif

    {{-- ================================================================ HISTORY --}}
    @if ($history->isNotEmpty())
        <x-ui.card :title="__('ai.scan.history')">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($history as $h)
                    <button type="button" wire:click="show({{ $h->id }})" wire:key="bs-{{ $h->id }}"
                            @class(['overflow-hidden rounded-2xl text-start ring-2 transition', 'ring-brand-500' => $result?->id === $h->id, 'ring-ink-100 hover:ring-ink-300' => $result?->id !== $h->id])>
                        <img src="{{ $h->imageUrl('front') }}" alt="" loading="lazy" class="aspect-[3/4] w-full bg-ink-50 object-cover">
                        <div class="p-2 text-[11px]">
                            <p class="font-bold text-ink-800" dir="ltr">{{ $h->scanned_at->format('d/m/Y') }}</p>
                            <p class="text-ink-500">
                                @if ($h->weight_kg)<span dir="ltr">{{ $h->weight_kg }} kg</span>@endif
                                @if ($h->body_fat_pct_estimate) · <span dir="ltr">{{ $h->body_fat_pct_estimate }}%</span>@endif
                                @if ($h->status !== 'analyzed') · {{ __('ai.scan.status.' . $h->status) }}@endif
                            </p>
                        </div>
                    </button>
                @endforeach
            </div>
        </x-ui.card>
    @endif
</div>
