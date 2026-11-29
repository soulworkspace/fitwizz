<div x-data="fitwizzVoiceCoach({ uploadError: @js(__('ai.errors.upload')) })"
     x-on:voice-coach-reply.window="showReply($event.detail)"
     x-on:keydown.escape.window="open = false"
     class="fixed bottom-[5.5rem] end-4 z-[55] flex flex-col items-end gap-3 md:bottom-6 md:end-6">

    {{-- Panel --}}
    <section x-show="open" x-cloak x-transition.origin.bottom.right
             class="w-[min(92vw,380px)] overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-ink-100"
             role="dialog" aria-label="{{ __('ai.voice.title') }}">
        <header class="flex items-center justify-between gap-2 bg-ink-950 px-4 py-3 text-white">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-brand-500 text-ink-950"><x-ui.icon name="sparkles" class="h-4 w-4" /></span>
                <div>
                    <p class="text-sm font-bold leading-tight">{{ __('ai.voice.title') }}</p>
                    <p class="text-[11px] text-ink-300">
                        @if ($remaining === null) {{ __('ai.voice.unlimited') }}
                        @else {{ trans_choice('ai.voice.remaining', $remaining, ['n' => $remaining]) }} @endif
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" x-on:click="toggleTts()" class="rounded-lg p-1.5 text-ink-300 hover:bg-white/10 hover:text-white"
                        :title="tts ? @js(__('ai.voice.mute')) : @js(__('ai.voice.unmute'))">
                    <x-ui.icon name="volume" class="h-5 w-5" x-show="tts" />
                    <x-ui.icon name="mute" class="h-5 w-5" x-show="!tts" x-cloak />
                </button>
                <button type="button" x-on:click="open = false" class="rounded-lg p-1.5 text-ink-300 hover:bg-white/10 hover:text-white" aria-label="{{ __('app.actions.close') }}">✕</button>
            </div>
        </header>

        <div class="max-h-[46vh] space-y-3 overflow-y-auto bg-ink-50/60 p-4 text-sm" x-ref="feed"
             x-effect="reply; busy; $nextTick(() => $refs.feed && ($refs.feed.scrollTop = $refs.feed.scrollHeight))">
            @unless ($configured)
                <p class="rounded-xl bg-amber-50 p-3 text-xs text-amber-900 ring-1 ring-amber-200">{{ __('ai.errors.not_configured') }}</p>
            @endunless

            @if ($logs->isEmpty())
                <div class="text-ink-600">
                    <p class="font-semibold text-ink-900">{{ __('ai.voice.hello') }}</p>
                    <ul class="mt-2 space-y-1.5 text-xs">
                        @foreach ((array) __('ai.voice.examples') as $ex)
                            <li class="rounded-xl bg-white px-3 py-2 ring-1 ring-ink-100">“{{ $ex }}”</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @foreach ($logs as $log)
                <div wire:key="vl-{{ $log->id }}" class="space-y-1.5">
                    @if ($log->transcript)
                        <div class="ms-8 rounded-2xl rounded-ee-md bg-ink-950 px-3 py-2 text-white" dir="auto">
                            @if ($log->input_type === 'voice')<x-ui.icon name="mic" class="me-1 inline h-3.5 w-3.5 text-brand-300" />@endif
                            {{ $log->transcript }}
                            @if ($log->translation)
                                <span class="mt-1 block border-t border-white/10 pt-1 text-[11px] text-ink-300" dir="auto">{{ $log->translation }}</span>
                            @endif
                        </div>
                    @endif
                    @php $items = collect($log->results['items'] ?? []); @endphp
                    @if ($items->isNotEmpty())
                        <div class="flex flex-wrap gap-1">
                            @foreach ($items as $it)
                                <span @class(['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1',
                                    'bg-brand-50 text-brand-800 ring-brand-200' => $it['ok'] ?? false,
                                    'bg-red-50 text-red-700 ring-red-200' => ! ($it['ok'] ?? false)])>
                                    {{ ($it['ok'] ?? false) ? '✓' : '!' }} {{ $it['label'] ?? '' }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                    @if ($log->reply_text)
                        <div class="me-8 rounded-2xl rounded-es-md bg-white px-3 py-2 text-ink-800 ring-1 ring-ink-100" dir="auto">{{ $log->reply_text }}</div>
                    @endif
                </div>
            @endforeach

            <div x-show="replyError && reply" x-cloak class="rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700 ring-1 ring-red-200" x-text="reply"></div>
            <div x-show="busy" x-cloak class="flex items-center gap-2 text-xs text-ink-500">
                <span class="flex gap-1"><span class="h-2 w-2 animate-bounce rounded-full bg-brand-500"></span><span class="h-2 w-2 animate-bounce rounded-full bg-brand-500 [animation-delay:120ms]"></span><span class="h-2 w-2 animate-bounce rounded-full bg-brand-500 [animation-delay:240ms]"></span></span>
                {{ __('ai.voice.thinking') }}
            </div>
            <p x-show="denied" x-cloak class="rounded-xl bg-amber-50 p-3 text-xs text-amber-900 ring-1 ring-amber-200">{{ __('ai.voice.mic_denied') }}</p>
            <p x-show="unsupported" x-cloak class="rounded-xl bg-amber-50 p-3 text-xs text-amber-900 ring-1 ring-amber-200">{{ __('ai.voice.unsupported') }}</p>
        </div>

        <form x-on:submit.prevent="sendText()" class="flex items-end gap-2 border-t border-ink-100 bg-white p-3">
            <input type="text" wire:model="text" maxlength="1500" dir="auto" placeholder="{{ __('ai.voice.type_placeholder') }}"
                   class="block w-full rounded-xl border-ink-200 text-sm focus:border-brand-500 focus:ring-brand-500" :disabled="busy || recording">
            <button type="submit" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-ink-950 text-white disabled:opacity-50" :disabled="busy || recording" aria-label="{{ __('ai.voice.send') }}">
                <x-ui.icon name="send" class="h-4 w-4 rtl:-scale-x-100" />
            </button>
        </form>
    </section>

    {{-- Recording pill --}}
    <div x-show="recording" x-cloak x-transition class="flex items-center gap-3 rounded-full bg-white py-2 pe-2 ps-4 shadow-xl ring-1 ring-ink-100">
        <span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-red-500"></span></span>
        <span class="text-sm font-bold tabular-nums text-ink-800" x-text="mmss()" dir="ltr"></span>
        <span class="text-xs text-ink-500">{{ __('ai.voice.listening') }}</span>
        <button type="button" x-on:click="cancel()" class="rounded-full px-2 py-1 text-xs font-semibold text-ink-500 hover:bg-ink-50">{{ __('ai.voice.cancel') }}</button>
    </div>

    {{-- Orb --}}
    <div class="flex items-center gap-2">
        <button type="button" x-show="!open && !recording" x-on:click="open = true" x-transition
                class="hidden rounded-full bg-white px-3 py-2 text-xs font-bold text-ink-700 shadow-lg ring-1 ring-ink-100 sm:block">
            {{ __('ai.voice.hint') }}
        </button>
        <button type="button" x-on:click="toggle()" :disabled="busy"
                class="relative flex h-16 w-16 items-center justify-center rounded-full text-ink-950 shadow-2xl transition focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-300 active:scale-95 disabled:cursor-wait"
                :class="recording ? 'bg-red-500 text-white' : (busy ? 'bg-ink-800 text-white' : 'bg-brand-500 hover:bg-brand-400')"
                :style="recording ? `box-shadow: 0 0 0 ${6 + level * 18}px rgba(239,68,68,.25)` : ''"
                :aria-label="recording ? @js(__('ai.voice.stop')) : @js(__('ai.voice.start'))">
            <span x-show="!recording && !busy && !speaking" class="absolute inset-0 animate-ping rounded-full bg-brand-400 opacity-20"></span>
            <x-ui.icon name="mic" class="relative h-7 w-7" x-show="!recording && !busy" />
            <span x-show="recording" x-cloak class="relative h-5 w-5 rounded-md bg-white"></span>
            <svg x-show="busy" x-cloak class="relative h-7 w-7 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            <span x-show="speaking" x-cloak class="absolute -top-1 -end-1 flex h-5 w-5 items-center justify-center rounded-full bg-white text-brand-700 shadow ring-1 ring-ink-100">
                <x-ui.icon name="volume" class="h-3 w-3" />
            </span>
        </button>
    </div>
</div>
