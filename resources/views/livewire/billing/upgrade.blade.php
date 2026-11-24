@php
    $isPro = $tier !== \App\Enums\PlanTier::Free;
    $fmt = fn ($n) => number_format((float) $n, 0, ',', ' ');
@endphp
<div class="space-y-6">
    {{-- Hero --}}
    <div class="relative isolate overflow-hidden rounded-3xl bg-ink-950 px-6 py-8 text-white sm:px-10 sm:py-10">
        <div class="absolute -end-20 -top-20 -z-10 h-72 w-72 rounded-full bg-brand-500/30 blur-3xl"></div>
        <div class="absolute -bottom-24 -start-10 -z-10 h-64 w-64 rounded-full bg-sky-500/20 blur-3xl"></div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-brand-300 ring-1 ring-white/15">
            <x-ui.icon name="sparkles" class="h-4 w-4" /> FITWIZZ PRO
        </span>
        <h1 class="mt-3 font-display text-3xl font-extrabold leading-tight sm:text-4xl">{{ $isPro ? __('pro.upgrade.title_pro') : __('pro.upgrade.title') }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-ink-300 sm:text-base">
            @if ($isPro && $expiresAt)
                {{ __('pro.upgrade.active_until', ['date' => $expiresAt->translatedFormat('d M Y')]) }}
            @else
                {{ __('pro.upgrade.subtitle') }}
            @endif
        </p>
        @if ($lockedFeature && ! $isPro && \Illuminate\Support\Facades\Lang::has('billing.feature_locked.' . $lockedFeature))
            <p class="mt-4 inline-flex items-center gap-2 rounded-xl bg-amber-400/10 px-3 py-2 text-sm font-semibold text-amber-200 ring-1 ring-amber-300/30">
                <x-ui.icon name="lock" class="h-4 w-4" /> {{ __('billing.feature_locked.' . $lockedFeature) }}
            </p>
        @endif
        <ul class="mt-6 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($features as $f)
                <li class="flex items-start gap-2 text-sm">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-500 text-ink-950"><x-ui.icon name="check" class="h-3.5 w-3.5" /></span>
                    <span><strong class="text-white">{{ __('pro.features.' . $f->value . '.title') }}</strong> <span class="text-ink-400">— {{ __('pro.features.' . $f->value . '.body') }}</span></span>
                </li>
            @endforeach
        </ul>
    </div>

    @if ($returnStatus === 'success')
        <x-ui.alert type="success">{{ __('pro.upgrade.return_success') }}</x-ui.alert>
    @elseif ($returnStatus === 'failed')
        <x-ui.alert type="error">{{ __('pro.upgrade.return_failed') }}</x-ui.alert>
    @endif

    @if ($pending)
        <div class="flex items-start gap-3 rounded-2xl bg-amber-50 p-4 text-amber-900 ring-1 ring-amber-200">
            <x-ui.icon name="clock" class="mt-0.5 h-5 w-5 shrink-0" />
            <div class="text-sm">
                <p class="font-bold">{{ __('pro.upgrade.pending_title') }}</p>
                <p>{{ __('pro.upgrade.pending_body', ['plan' => $pending->plan->name(), 'method' => $pending->payment_method->label(), 'date' => $pending->created_at->format('d/m/Y')]) }}</p>
            </div>
        </div>
    @endif

    {{-- Plans --}}
    <div>
        <h2 class="mb-3 font-display text-xl font-extrabold text-ink-950">{{ $isPro ? __('pro.upgrade.renew') : __('pro.upgrade.choose_plan') }}</h2>
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($plans as $plan)
                @php $active = $plan->id === $selected?->id; @endphp
                <button type="button" wire:key="plan-{{ $plan->id }}" wire:click="choosePlan({{ $plan->id }})"
                        @class([
                            'relative rounded-3xl p-5 text-start ring-2 transition focus:outline-none',
                            'bg-white shadow-lift ring-brand-500' => $active,
                            'bg-white ring-ink-100 hover:ring-ink-300' => ! $active,
                        ])>
                    @if ($plan->is_featured)
                        <span class="absolute -top-3 start-5 rounded-full bg-brand-500 px-3 py-0.5 text-[11px] font-extrabold text-ink-950">{{ __('pro.upgrade.best_value') }}</span>
                    @endif
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-ink-900">{{ $plan->name() }}</span>
                        <span @class(['flex h-5 w-5 items-center justify-center rounded-full ring-2', 'bg-brand-500 ring-brand-500 text-ink-950' => $active, 'ring-ink-200' => ! $active])>
                            @if ($active)<x-ui.icon name="check" class="h-3.5 w-3.5" />@endif
                        </span>
                    </div>
                    <div class="mt-3 flex items-baseline gap-1">
                        <span class="font-display text-3xl font-extrabold tabular-nums text-ink-950">{{ $fmt($plan->price_dzd) }}</span>
                        <span class="text-sm font-bold text-ink-500">{{ __('pro.upgrade.dzd') }}</span>
                    </div>
                    <p class="mt-1 text-xs text-ink-500">
                        {{ trans_choice('pro.upgrade.duration', $plan->duration_days, ['n' => $plan->duration_days]) }}
                        @if ($plan->duration_days > 31) · {{ __('pro.upgrade.per_month', ['p' => $fmt($plan->monthlyEquivalentDzd())]) }}@endif
                    </p>
                    @if ($plan->highlightsFor())
                        <ul class="mt-3 space-y-1 text-xs text-ink-600">
                            @foreach ($plan->highlightsFor() as $h)<li class="flex gap-1.5"><x-ui.icon name="check" class="h-3.5 w-3.5 text-brand-600" />{{ $h }}</li>@endforeach
                        </ul>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    {{-- Payment --}}
    @if ($selected)
        <x-ui.card :title="__('pro.upgrade.payment')" :subtitle="__('pro.upgrade.payment_hint')">
            @if ($methods->isEmpty())
                <x-ui.alert type="warning">{{ __('pro.upgrade.no_methods') }}</x-ui.alert>
            @else
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($methods as $m)
                        <button type="button" wire:key="pm-{{ $m->value }}" wire:click="chooseMethod('{{ $m->value }}')"
                                @class(['flex items-center gap-3 rounded-2xl p-3 text-start ring-2 transition',
                                        'bg-brand-50 ring-brand-500' => $method === $m->value,
                                        'bg-white ring-ink-100 hover:ring-ink-300' => $method !== $m->value])>
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-ink-950 text-[10px] font-extrabold uppercase text-white">
                                {{ ['chargily' => 'CIB', 'stripe' => 'VISA', 'ccp' => 'CCP', 'baridimob' => 'BM'][$m->value] }}
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-bold text-ink-900">{{ $m->label() }}</span>
                                <span class="block text-[11px] text-ink-500">{{ __('pro.payment_method_hint.' . $m->value) }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="mt-5 rounded-2xl bg-ink-50 p-4 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-ink-600">{{ __('pro.upgrade.total') }} — {{ $selected->name() }}</span>
                        <span class="font-display text-xl font-extrabold text-ink-950" dir="ltr">
                            @if ($methodEnum === \App\Enums\PaymentMethod::Stripe && $selected->price_usd)
                                ${{ number_format((float) $selected->price_usd, 2) }}
                            @else
                                {{ $fmt($selected->price_dzd) }} DZD
                            @endif
                        </span>
                    </div>
                </div>

                @if ($methodEnum?->isManual())
                    <div class="mt-5 grid gap-5 lg:grid-cols-2">
                        <div class="rounded-2xl bg-white p-4 ring-1 ring-ink-100">
                            <p class="mb-2 text-sm font-bold text-ink-900">{{ __('pro.upgrade.transfer_to') }}</p>
                            <dl class="space-y-2 text-sm" x-data="{ copied: null, copy(v, k) { navigator.clipboard?.writeText(v); this.copied = k; setTimeout(() => this.copied = null, 1500) } }">
                                @php
                                    $rows = $methodEnum === \App\Enums\PaymentMethod::Ccp
                                        ? ['account_name' => $manual['account_name'] ?? '', 'ccp_account' => $manual['ccp_account'] ?? '', 'ccp_key' => $manual['ccp_key'] ?? '']
                                        : ['account_name' => $manual['account_name'] ?? '', 'baridimob_rip' => $manual['baridimob_rip'] ?? ''];
                                @endphp
                                @foreach (array_filter($rows) as $k => $v)
                                    <div class="flex items-center justify-between gap-2 rounded-xl bg-ink-50 px-3 py-2">
                                        <dt class="text-xs text-ink-500">{{ __('pro.upgrade.manual.' . $k) }}</dt>
                                        <dd class="flex items-center gap-2 font-bold tabular-nums text-ink-900" dir="ltr">
                                            {{ $v }}
                                            <button type="button" x-on:click="copy(@js($v), @js($k))" class="text-xs font-semibold text-brand-700">
                                                <span x-show="copied !== @js($k)">{{ __('pro.upgrade.copy') }}</span>
                                                <span x-show="copied === @js($k)" x-cloak>✓</span>
                                            </button>
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                            <ol class="mt-3 list-decimal space-y-1 ps-5 text-xs text-ink-600">
                                @foreach ((array) __('pro.upgrade.manual_steps') as $step)<li>{{ $step }}</li>@endforeach
                            </ol>
                        </div>

                        <form wire:submit="subscribe" class="space-y-3" novalidate>
                            <x-ui.input :label="__('pro.upgrade.payer_name')" model="payerName" maxlength="120" />
                            <x-ui.input :label="__('pro.upgrade.transfer_ref')" model="transferRef" maxlength="120" dir="ltr" />
                            <div>
                                <span class="mb-1 block text-sm font-medium text-slate-700">{{ __('pro.upgrade.receipt') }}</span>
                                <label class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-2xl border-2 border-dashed border-ink-200 bg-ink-50 px-4 py-6 text-center text-sm text-ink-500 hover:border-brand-400">
                                    @if ($receipt && str_starts_with((string) $receipt->getMimeType(), 'image/'))
                                        <img src="{{ $receipt->temporaryUrl() }}" alt="" class="max-h-40 rounded-xl object-contain">
                                    @elseif ($receipt)
                                        <x-ui.icon name="file" class="h-8 w-8 text-brand-600" />
                                        <span class="font-semibold text-ink-800">{{ $receipt->getClientOriginalName() }}</span>
                                    @else
                                        <x-ui.icon name="download" class="h-8 w-8 rotate-180" />
                                        <span>{{ __('pro.upgrade.receipt_hint') }}</span>
                                    @endif
                                    <input type="file" wire:model="receipt" accept="image/jpeg,image/png,image/webp,application/pdf" class="sr-only">
                                </label>
                                <div wire:loading wire:target="receipt" class="mt-1 text-xs text-ink-500">{{ __('pro.chat.uploading') }}</div>
                                @error('receipt')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <x-ui.button type="submit" loading="subscribe" class="w-full" size="lg" :disabled="(bool) $pending">
                                {{ __('pro.upgrade.submit_manual') }}
                            </x-ui.button>
                        </form>
                    </div>
                @elseif ($methodEnum)
                    <x-ui.button wire:click="subscribe" loading="subscribe" class="mt-5 w-full sm:w-auto" size="lg">
                        <x-ui.icon name="lock" class="h-4 w-4" /> {{ __('pro.upgrade.pay_now', ['method' => $methodEnum->label()]) }}
                    </x-ui.button>
                    <p class="mt-2 text-xs text-ink-500">{{ __('pro.upgrade.secure_note') }}</p>
                @endif
            @endif
        </x-ui.card>
    @endif

    {{-- History --}}
    @if ($history->isNotEmpty())
        <x-ui.card :title="__('pro.upgrade.history')">
            <ul class="divide-y divide-ink-100 text-sm">
                @foreach ($history as $s)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <span class="font-semibold text-ink-800">{{ $s->plan?->name() }} <span class="text-xs font-normal text-ink-500">· {{ $s->payment_method->label() }}</span></span>
                        <span class="flex items-center gap-2">
                            @if ($s->ends_at && $s->status === \App\Enums\SubscriptionStatus::Active)
                                <span class="text-xs text-ink-500" dir="ltr">→ {{ $s->ends_at->format('d/m/Y') }}</span>
                            @endif
                            <x-ui.badge :color="['active' => 'brand', 'pending' => 'amber', 'rejected' => 'red'][$s->status->value] ?? 'slate'">{{ $s->status->label() }}</x-ui.badge>
                        </span>
                        @if ($s->status === \App\Enums\SubscriptionStatus::Rejected && $s->admin_note)
                            <p class="w-full text-xs text-red-600">{{ $s->admin_note }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</div>
