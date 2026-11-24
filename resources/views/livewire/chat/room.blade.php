<div class="space-y-4"
     x-data="{
        open: false, api: null, callId: null, loading: false,
        load(src) {
            return window.JitsiMeetExternalAPI ? Promise.resolve() : new Promise((ok, fail) => {
                const s = document.createElement('script'); s.src = src; s.async = true; s.onload = ok; s.onerror = fail; document.head.appendChild(s);
            });
        },
        async start(d) {
            if (this.api) return;
            this.open = true; this.loading = true; this.callId = d.callId;
            await this.$nextTick();
            try { await this.load(d.script); } catch (e) { this.loading = false; this.open = false; return; }
            const opts = {
                roomName: d.room, parentNode: this.$refs.jitsi, width: '100%', height: '100%', lang: d.lang,
                userInfo: { displayName: d.name },
                configOverwrite: { disableDeepLinking: true, prejoinConfig: { enabled: true } },
                interfaceConfigOverwrite: { MOBILE_APP_PROMO: false, SHOW_JITSI_WATERMARK: false },
            };
            if (d.jwt) opts.jwt = d.jwt;
            this.api = new JitsiMeetExternalAPI(d.domain, opts);
            this.api.addListener('videoConferenceJoined', () => this.loading = false);
            this.api.addListener('readyToClose', () => this.close(false));
            setTimeout(() => this.loading = false, 4000);
        },
        close(end) {
            this.api?.dispose(); this.api = null; this.open = false;
            if (end && this.callId) this.$wire.endCall(this.callId);
        },
     }"
     x-on:open-call.window="start($event.detail)">

    {{-- Header --}}
    <x-ui.card class="!p-4">
        <div class="flex items-center gap-3">
            @php $initials = collect(preg_split('/\s+/u', trim($peer->name)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''); @endphp
            @if ($peer->avatar)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($peer->avatar) }}" alt="" class="h-12 w-12 shrink-0 rounded-2xl object-cover ring-1 ring-ink-100">
            @else
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 font-extrabold text-brand-700 ring-1 ring-brand-200" aria-hidden="true">{{ $initials }}</div>
            @endif
            <div class="min-w-0 flex-1">
                <h1 class="truncate font-display text-lg font-extrabold text-ink-950">{{ $peer->name }}</h1>
                <p class="text-xs text-ink-500">{{ $isCoach ? __('pro.chat.your_client') : __('pro.chat.your_coach') }}</p>
            </div>

            @if ($unlocked && $linkActive)
                @if ($activeCall)
                    <x-ui.button wire:click="joinCall({{ $activeCall->id }})" loading="joinCall" class="!bg-emerald-500">
                        <x-ui.icon name="video" class="h-4 w-4" />
                        <span class="hidden sm:inline">{{ __('pro.chat.join_call') }}</span>
                    </x-ui.button>
                @elseif ($callsAllowed)
                    <x-ui.button wire:click="startCall" loading="startCall" variant="dark">
                        <x-ui.icon name="video" class="h-4 w-4" />
                        <span class="hidden sm:inline">{{ __('pro.chat.start_call') }}</span>
                    </x-ui.button>
                @endif
            @endif

            <x-ui.button variant="ghost" :href="$isCoach ? route('coach.clients.show', $peer) : route('member.coach')" class="!px-3">
                <x-ui.icon name="user" class="h-5 w-5" />
            </x-ui.button>
        </div>
    </x-ui.card>

    @if (! $linkActive)
        <x-ui.alert type="warning">{{ __('pro.chat.link_inactive') }}</x-ui.alert>
    @elseif (! $unlocked)
        <div class="rounded-3xl bg-gradient-to-br from-ink-950 to-ink-800 p-5 text-white">
            <p class="font-bold">{{ __('pro.chat.locked_title') }}</p>
            <p class="mt-1 text-sm text-ink-300">{{ $isCoach ? __('pro.chat.locked_coach') : __('pro.chat.locked_member') }}</p>
            @unless ($isCoach)
                <x-ui.button :href="route('member.upgrade', ['feature' => 'coach_chat'])" class="mt-3">{{ __('pro.upgrade.cta') }}</x-ui.button>
            @endunless
        </div>
    @endif

    {{-- Messages --}}
    <section class="overflow-hidden rounded-3xl bg-white shadow-lift ring-1 ring-ink-100">
        <div wire:poll.4s.visible
             x-data="{ stick: true }"
             x-init="
                const el = $el; el.scrollTop = el.scrollHeight;
                new MutationObserver(() => { if (stick) el.scrollTop = el.scrollHeight }).observe(el, { childList: true, subtree: true });
             "
             x-on:scroll.debounce.50ms="stick = ($el.scrollHeight - $el.scrollTop - $el.clientHeight) < 120"
             x-on:chat-scroll.window="stick = true; $nextTick(() => $el.scrollTop = $el.scrollHeight)"
             class="h-[58vh] space-y-2 overflow-y-auto overscroll-contain bg-ink-50/60 p-4 sm:p-5">

            @if ($hasOlder)
                <div class="text-center">
                    <button type="button" wire:click="loadOlder" class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-ink-600 ring-1 ring-ink-100 hover:bg-ink-50">
                        {{ __('pro.chat.load_older') }}
                    </button>
                </div>
            @endif

            @forelse ($messages as $m)
                @php $mine = $m->sender_id === $me->id; @endphp
                <div wire:key="m-{{ $m->id }}" @class(['flex', 'justify-end' => $mine, 'justify-start' => ! $mine])>
                    @if ($m->type === \App\Models\ChatMessage::TYPE_CALL)
                        <div class="mx-auto flex items-center gap-2 rounded-2xl bg-white px-4 py-2 text-xs text-ink-600 ring-1 ring-ink-100">
                            <x-ui.icon name="video" class="h-4 w-4 text-brand-600" />
                            <span>{{ $mine ? __('pro.chat.you_started_call') : __('pro.chat.peer_started_call', ['name' => $peer->name]) }}</span>
                            @if ($m->videoCall?->isLive() && $unlocked && $linkActive)
                                <button type="button" wire:click="joinCall({{ $m->video_call_id }})" class="font-bold text-brand-700 hover:underline">{{ __('pro.chat.join') }}</button>
                            @else
                                <span class="text-ink-400">· {{ __('pro.chat.call_ended') }}</span>
                            @endif
                        </div>
                    @else
                        <div @class([
                            'max-w-[82%] rounded-2xl px-3.5 py-2 text-sm shadow-sm sm:max-w-[70%]',
                            'rounded-ee-md bg-brand-500 text-ink-950' => $mine,
                            'rounded-es-md bg-white text-ink-800 ring-1 ring-ink-100' => ! $mine,
                        ])>
                            @if ($m->image_path)
                                <a href="{{ $m->imageUrl() }}" target="_blank" rel="noopener" class="mb-1 block">
                                    <img src="{{ $m->imageUrl() }}" alt="" loading="lazy" class="max-h-72 w-full rounded-xl object-cover">
                                </a>
                            @endif
                            @if ($m->body)
                                <p class="whitespace-pre-line break-words leading-relaxed">{{ $m->body }}</p>
                            @endif
                            <div @class(['mt-0.5 flex items-center justify-end gap-1 text-[10px]', 'text-ink-800/70' => $mine, 'text-ink-400' => ! $mine])>
                                <span dir="ltr">{{ $m->created_at->format('H:i') }}</span>
                                @if ($mine)<x-ui.icon name="check" :class="$m->read_at ? 'h-3 w-3 text-ink-950' : 'h-3 w-3 opacity-60'" />@endif
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="grid h-full place-items-center text-center text-sm text-ink-500">
                    <div>
                        <x-ui.icon name="chat" class="mx-auto mb-2 h-10 w-10 text-ink-300" />
                        {{ __('pro.chat.empty') }}
                    </div>
                </div>
            @endforelse
        </div>

        {{-- Composer --}}
        @if ($unlocked && $linkActive)
            <form wire:submit="send" class="border-t border-ink-100 bg-white p-3">
                @if ($photo)
                    <div class="mb-2 flex items-center gap-2">
                        <img src="{{ $photo->temporaryUrl() }}" alt="" class="h-16 w-16 rounded-xl object-cover ring-1 ring-ink-100">
                        <button type="button" wire:click="removePhoto" class="text-xs font-semibold text-red-600 hover:underline">{{ __('app.actions.delete') }}</button>
                    </div>
                @endif
                @error('photo')<p class="mb-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                @error('body')<p class="mb-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror

                <div class="flex items-end gap-2">
                    <label class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl text-ink-500 ring-1 ring-ink-100 hover:bg-ink-50" title="{{ __('pro.chat.attach') }}">
                        <x-ui.icon name="image" class="h-5 w-5" />
                        <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
                    </label>
                    <textarea wire:model="body" rows="1" maxlength="2000"
                              x-data x-on:keydown.enter="if (! $event.shiftKey && window.innerWidth > 768) { $event.preventDefault(); $wire.send() }"
                              x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 140) + 'px'"
                              placeholder="{{ __('pro.chat.placeholder') }}"
                              class="block min-h-[44px] w-full resize-none rounded-xl border-ink-200 text-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                    <x-ui.button type="submit" loading="send" class="h-11 shrink-0 !px-4">
                        <x-ui.icon name="send" class="h-5 w-5 rtl:-scale-x-100" />
                    </x-ui.button>
                </div>
                <div wire:loading wire:target="photo" class="mt-1 text-xs text-ink-500">{{ __('pro.chat.uploading') }}</div>
            </form>
        @endif
    </section>

    {{-- Video call overlay --}}
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex flex-col bg-ink-950" role="dialog" aria-modal="true">
        <div class="flex items-center justify-between gap-3 px-4 py-3 text-white">
            <div class="flex items-center gap-2 text-sm font-semibold">
                <span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-red-500"></span></span>
                {{ __('pro.chat.call_with', ['name' => $peer->name]) }}
            </div>
            <div class="flex gap-2">
                <button type="button" x-on:click="close(false)" class="rounded-xl px-3 py-2 text-sm font-semibold text-ink-300 ring-1 ring-white/20 hover:bg-white/10">{{ __('pro.chat.minimize') }}</button>
                <button type="button" x-on:click="close(true)" class="rounded-xl bg-red-600 px-3 py-2 text-sm font-bold text-white hover:bg-red-700">{{ __('pro.chat.end_call') }}</button>
            </div>
        </div>
        <div class="relative flex-1">
            <div x-show="loading" class="absolute inset-0 grid place-items-center text-sm text-ink-300">{{ __('pro.chat.connecting') }}</div>
            <div x-ref="jitsi" wire:ignore class="h-full w-full"></div>
        </div>
    </div>
</div>
