<div class="space-y-5">
    <x-ui.page-header :title="__('app.coach_profile.title')" :subtitle="__('app.coach_profile.subtitle')" />

    <x-ui.card :title="__('app.coach_profile.code')" :subtitle="__('app.coach_profile.code_hint')">
        <div x-data="{ copied: false }" class="flex flex-wrap items-center gap-3">
            <code dir="ltr" class="rounded-xl bg-slate-100 px-4 py-2 font-mono text-xl font-bold tracking-[0.25em] text-slate-900">{{ $code }}</code>
            <x-ui.button variant="secondary"
                x-on:click="navigator.clipboard?.writeText(@js($code)); copied = true; setTimeout(() => copied = false, 1500)">
                <span x-show="! copied">{{ __('app.coach_profile.copy') }}</span>
                <span x-show="copied" x-cloak>{{ __('app.coach_profile.copied') }}</span>
            </x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.card>
        <form wire:submit="save" class="space-y-4" novalidate>
            <x-ui.input :label="__('app.coach_profile.headline')" model="headline" :hint="__('app.coach_profile.headline_hint')" maxlength="120" />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input :label="__('app.coach_profile.specialties')" model="specialties" :hint="__('app.coach_profile.specialties_hint')" />
                <x-ui.input :label="__('app.coach_profile.years_experience')" model="years_experience" type="number" min="0" max="60" inputmode="numeric" />
                <x-ui.input :label="__('app.coach_profile.availability')" model="availability" :hint="__('app.coach_profile.availability_hint')" />
                <x-ui.input :label="__('app.coach_profile.location')" model="location" />
            </div>

            {{-- Gym / club location (map + directions for members) --}}
            <fieldset class="rounded-2xl bg-ink-50 p-4"
                      x-data="{ busy: false, err: false, locate() {
                          if (! navigator.geolocation) { this.err = true; return; }
                          this.busy = true; this.err = false;
                          navigator.geolocation.getCurrentPosition(
                              (p) => { this.$wire.set('latitude', p.coords.latitude.toFixed(7)); this.$wire.set('longitude', p.coords.longitude.toFixed(7)); this.busy = false; },
                              () => { this.err = true; this.busy = false; },
                              { enableHighAccuracy: true, timeout: 10000 });
                      } }">
                <legend class="flex items-center gap-1.5 px-1 text-sm font-bold text-ink-800"><x-ui.icon name="map" class="h-4 w-4" /> {{ __('pro.coach_location.section') }}</legend>
                <p class="mb-3 text-xs text-ink-500">{{ __('pro.coach_location.map_hint') }}</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input :label="__('pro.coach_location.city')" model="city" maxlength="80" />
                    <x-ui.input :label="__('pro.coach_location.address')" model="address" maxlength="255" />
                    <x-ui.input :label="__('pro.coach_location.latitude')" model="latitude" inputmode="decimal" dir="ltr" placeholder="33.8000000" />
                    <x-ui.input :label="__('pro.coach_location.longitude')" model="longitude" inputmode="decimal" dir="ltr" placeholder="2.8650000" />
                    <div class="sm:col-span-2">
                        <x-ui.input :label="__('pro.coach_location.google_maps_url')" model="google_maps_url" type="url" dir="ltr" placeholder="https://maps.app.goo.gl/..." />
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <x-ui.button variant="secondary" x-on:click="locate()" x-bind:disabled="busy">
                        <x-ui.icon name="navigation" class="h-4 w-4" />
                        <span x-show="! busy">{{ __('pro.coach_location.use_my_location') }}</span>
                        <span x-show="busy" x-cloak>{{ __('pro.coach_location.locating') }}</span>
                    </x-ui.button>
                    <span x-show="err" x-cloak class="text-xs font-medium text-red-600">{{ __('pro.coach_location.location_error') }}</span>
                </div>
                @if ($profile->mapEmbedUrl())
                    <iframe src="{{ $profile->mapEmbedUrl() }}" class="mt-3 h-56 w-full rounded-xl border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="map"></iframe>
                @endif
            </fieldset>

            @foreach (['certifications' => 4, 'bio' => 5] as $field => $rows)
                <label class="block">
                    <span class="mb-1 block text-sm font-medium text-slate-700">{{ __('app.coach_profile.' . $field) }}</span>
                    <textarea wire:model="{{ $field }}" rows="{{ $rows }}" @class([
                        'block w-full rounded-xl text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500',
                        'border-red-400' => $errors->has($field),
                        'border-slate-300' => ! $errors->has($field),
                    ])></textarea>
                    @if ($field === 'certifications')
                        <span class="mt-1 block text-xs text-slate-500">{{ __('app.coach_profile.certifications_hint') }}</span>
                    @endif
                    @error($field)<span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>@enderror
                </label>
            @endforeach

            <x-ui.input :label="__('app.coach_profile.whatsapp')" model="whatsapp" type="tel" dir="ltr" />

            <div class="space-y-2">
                @foreach (['accepting_clients', 'show_contact'] as $toggle)
                    <label class="flex items-start gap-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="{{ $toggle }}" class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>{{ __('app.coach_profile.' . $toggle) }}</span>
                    </label>
                @endforeach
            </div>

            <x-ui.button type="submit" loading="save">{{ __('app.coach_profile.save') }}</x-ui.button>
        </form>
    </x-ui.card>

    {{-- Reviews received --}}
    <x-ui.card :title="__('pro.reviews.title')" :subtitle="trans_choice('pro.reviews.count', $profile->reviews_count, ['n' => $profile->reviews_count])">
        @if ($profile->reviews_count > 0)
            <x-slot:actions>
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-3 py-1 text-sm font-extrabold text-amber-700 ring-1 ring-amber-200" dir="ltr">
                    ★ {{ number_format($profile->rating_avg, 1) }}
                </span>
            </x-slot:actions>
        @endif
        <ul class="divide-y divide-ink-100">
            @forelse ($reviews as $r)
                <li class="py-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-ink-800">{{ $r->member?->name }}</span>
                        <span class="text-amber-500" dir="ltr">{{ str_repeat('★', $r->rating) }}<span class="text-ink-200">{{ str_repeat('★', 5 - $r->rating) }}</span></span>
                    </div>
                    @if ($r->comment)<p class="mt-1 whitespace-pre-line text-ink-600">{{ $r->comment }}</p>@endif
                </li>
            @empty
                <li class="py-2 text-sm text-ink-500">{{ trans_choice('pro.reviews.count', 0) }}</li>
            @endforelse
        </ul>
    </x-ui.card>
</div>
