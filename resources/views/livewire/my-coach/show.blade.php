<div class="space-y-5">
    <x-ui.page-header :title="__('app.my_coach.title')" :subtitle="__('app.my_coach.subtitle')" />

    @if ($links->isEmpty())
        <x-ui.empty :title="__('app.my_coach.empty_title')" icon="user">{{ __('app.my_coach.empty_body') }}</x-ui.empty>
    @endif

    @foreach ($links as $link)
        @php
            $coach = $link->coach;
            $p = $coach->coachProfile;
            $showContact = $coach->is_active && ($p?->show_contact ?? true);
            $initials = collect(preg_split('/\s+/u', trim($coach->name)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
            $wa = $coach->whatsapp ? preg_replace('/\D+/', '', $coach->whatsapp) : null;
        @endphp

        <x-ui.card wire:key="coach-{{ $link->id }}">
            {{-- Identity --}}
            <div class="flex flex-wrap items-start gap-4">
                @if ($coach->avatar)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($coach->avatar) }}" alt="" class="h-16 w-16 shrink-0 rounded-2xl object-cover ring-1 ring-slate-200">
                @else
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-xl font-extrabold text-brand-700 ring-1 ring-brand-200" aria-hidden="true">{{ $initials }}</div>
                @endif

                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ $coach->name }}</h2>
                    @if ($p?->headline)
                        <p class="text-sm text-slate-600">{{ $p->headline }}</p>
                    @endif
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <x-ui.badge :color="$coach->is_active ? 'brand' : 'red'">{{ $coach->is_active ? __('app.my_coach.status_active') : __('app.my_coach.status_inactive') }}</x-ui.badge>
                        @if ($p && ! $p->accepting_clients)
                            <x-ui.badge color="amber">{{ __('app.my_coach.not_accepting') }}</x-ui.badge>
                        @endif
                        <x-ui.badge>{{ __('app.my_coach.linked_since') }} <span dir="ltr">{{ $link->consent_granted_at->format('Y-m-d') }}</span></x-ui.badge>
                    </div>
                </div>

                <div class="flex w-full gap-2 sm:w-auto">
                    <x-ui.button variant="secondary" class="flex-1 sm:flex-none" x-on:click="document.getElementById('link-coach')?.scrollIntoView({ behavior: 'smooth' })">
                        <x-ui.icon name="swap" class="h-4 w-4" /> {{ __('app.my_coach.change') }}
                    </x-ui.button>
                    <x-ui.button variant="ghost" class="flex-1 text-red-600 hover:bg-red-50 sm:flex-none" loading="unlink"
                        wire:click="unlink({{ $link->id }})" wire:confirm="{{ __('app.my_coach.unlink_confirm') }}">
                        <x-ui.icon name="trash" class="h-4 w-4" /> {{ __('app.my_coach.unlink') }}
                    </x-ui.button>
                </div>
            </div>

            {{-- Details --}}
            <dl class="mt-5 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('app.my_coach.specialties') }}</dt>
                    <dd class="mt-1 flex flex-wrap gap-1.5">
                        @forelse ($p?->specialties ?? [] as $s)
                            <x-ui.badge color="blue">{{ $s }}</x-ui.badge>
                        @empty
                            <span class="text-slate-400">—</span>
                        @endforelse
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('app.my_coach.experience') }}</dt>
                    <dd class="mt-1 text-slate-800">{{ $p?->years_experience !== null ? trans_choice('app.my_coach.years', $p->years_experience, ['n' => $p->years_experience]) : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('app.my_coach.availability') }}</dt>
                    <dd class="mt-1 text-slate-800">{{ $p?->availability ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('app.my_coach.location') }}</dt>
                    <dd class="mt-1 text-slate-800">{{ $p?->location ?: '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('app.my_coach.certifications') }}</dt>
                    <dd class="mt-1">
                        @if ($p?->certifications)
                            <ul class="list-inside list-disc space-y-0.5 text-slate-800">
                                @foreach ($p->certifications as $cert)<li>{{ $cert }}</li>@endforeach
                            </ul>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </dd>
                </div>
                @if ($coach->bio)
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('app.my_coach.about') }}</dt>
                        <dd class="mt-1 whitespace-pre-line leading-relaxed text-slate-700">{{ $coach->bio }}</dd>
                    </div>
                @endif
            </dl>

            {{-- Contact --}}
            <div class="mt-5 border-t border-slate-100 pt-4">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('app.my_coach.contact') }}</h3>
                @if ($showContact)
                    <div class="mt-2 flex flex-wrap gap-2">
                        @if ($coach->email)
                            <x-ui.button variant="secondary" :href="'mailto:' . $coach->email" :navigate="false" class="!py-2"><span dir="ltr">{{ $coach->email }}</span></x-ui.button>
                        @endif
                        @if ($coach->phone)
                            <x-ui.button variant="secondary" :href="'tel:' . $coach->phone" :navigate="false" class="!py-2"><span dir="ltr">{{ $coach->phone }}</span></x-ui.button>
                        @endif
                        @if ($wa)
                            <x-ui.button variant="secondary" :href="'https://wa.me/' . $wa" :navigate="false" target="_blank" rel="noopener noreferrer" class="!py-2">{{ __('app.my_coach.whatsapp') }}</x-ui.button>
                        @endif
                    </div>
                @else
                    <p class="mt-2 text-sm text-slate-500">{{ $coach->is_active ? __('app.my_coach.contact_hidden') : __('app.my_coach.inactive_note') }}</p>
                @endif
            </div>

            {{-- What this coach can see --}}
            <div class="mt-4 rounded-xl bg-slate-50 px-3 py-2.5 text-sm text-slate-600">
                <span class="font-semibold text-slate-700">{{ __('app.my_coach.shared') }}:</span>
                {{ collect($link->scopes)->map(fn ($s) => __('app.coach_access.scope.' . $s))->implode('، ') }}
            </div>
        </x-ui.card>
    @endforeach

    {{-- Link / change form --}}
    <x-ui.card id="link-coach"
        :title="$links->isEmpty() ? __('app.my_coach.link_title') : __('app.my_coach.change_title')"
        :subtitle="__('app.my_coach.link_subtitle')">
        <form wire:submit="link" class="space-y-4" novalidate>
            <x-ui.input :label="__('app.my_coach.identifier')" model="identifier" dir="ltr" autocomplete="off"
                :hint="__('app.my_coach.identifier_hint')" />

            <x-ui.chip-group :label="__('app.coach_access.what_to_share')" model="scopes"
                :options="collect(\App\Models\CoachClientLink::SCOPES)->mapWithKeys(fn ($s) => [$s => __('app.coach_access.scope.' . $s)])->all()" />
            @error('scopes')<p class="-mt-2 text-xs font-medium text-red-600">{{ $message }}</p>@enderror

            @if ($links->isNotEmpty())
                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="checkbox" wire:model="replace" class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>{{ __('app.my_coach.replace') }}</span>
                </label>
            @endif

            <x-ui.button type="submit" loading="link">{{ __('app.my_coach.submit') }}</x-ui.button>
        </form>
    </x-ui.card>
</div>
