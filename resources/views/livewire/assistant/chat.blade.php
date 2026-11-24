<div class="space-y-4">
    <x-ui.page-header :title="__('pro.assistant.title')" :subtitle="__('pro.assistant.subtitle')">
        @if ($limit !== null)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-bold text-ink-700 ring-1 ring-ink-100">
                <x-ui.icon name="sparkles" class="h-4 w-4 text-brand-600" />
                {{ trans_choice('pro.assistant.remaining', $remaining, ['n' => $remaining, 'max' => $limit]) }}
            </span>
            <x-ui.button :href="route('member.upgrade', ['feature' => 'unlimited_assistant'])" size="md">{{ __('pro.upgrade.go_pro') }}</x-ui.button>
        @else
            <x-ui.badge color="brand">{{ __('pro.assistant.unlimited') }}</x-ui.badge>
        @endif
        @if ($messages->isNotEmpty())
            <x-ui.button variant="ghost" wire:click="clear" wire:confirm="{{ __('pro.assistant.clear_confirm') }}">
                <x-ui.icon name="trash" class="h-4 w-4" /> {{ __('pro.assistant.clear') }}
            </x-ui.button>
        @endif
    </x-ui.page-header>

    @unless ($configured)
        <x-ui.alert type="warning">{{ __('pro.assistant.errors.not_configured') }}</x-ui.alert>
    @endunless

    <section class="overflow-hidden rounded-3xl bg-white shadow-lift ring-1 ring-ink-100">
        <div x-data x-init="$el.scrollTop = $el.scrollHeight"
             x-on:assistant-scroll.window="$nextTick(() => $el.scrollTop = $el.scrollHeight)"
             class="h-[58vh] space-y-4 overflow-y-auto overscroll-contain bg-ink-50/60 p-4 sm:p-6">

            @if ($messages->isEmpty())
                <div class="mx-auto max-w-lg py-6 text-center">
                    <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500 text-ink-950 shadow-glow">
                        <x-ui.icon name="sparkles" class="h-7 w-7" />
                    </div>
                    <p class="font-display text-lg font-extrabold text-ink-900">{{ __('pro.assistant.hello') }}</p>
                    <p class="mt-1 text-sm text-ink-500">{{ __('pro.assistant.hello_body') }}</p>
                    <div class="mt-5 grid gap-2 sm:grid-cols-2">
                        @foreach ((array) __('pro.assistant.suggestions') as $i => $s)
                            <button type="button" wire:click="useSuggestion({{ $i }})"
                                    class="rounded-2xl bg-white px-3 py-2.5 text-start text-sm text-ink-700 ring-1 ring-ink-100 transition hover:ring-brand-400">{{ $s }}</button>
                        @endforeach
                    </div>
                </div>
            @endif

            @foreach ($messages as $m)
                @if ($m->role === \App\Models\AiChatMessage::ROLE_USER)
                    <div wire:key="ai-{{ $m->id }}" class="flex justify-end">
                        <div class="max-w-[85%] whitespace-pre-line rounded-2xl rounded-ee-md bg-ink-950 px-4 py-2.5 text-sm text-white sm:max-w-[70%]">{{ $m->content }}</div>
                    </div>
                @else
                    <div wire:key="ai-{{ $m->id }}" class="flex items-start gap-2.5">
                        <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-ink-950">
                            <x-ui.icon name="sparkles" class="h-4 w-4" />
                        </div>
                        <div class="prose prose-sm max-w-[85%] rounded-2xl rounded-ss-md bg-white px-4 py-3 text-ink-800 ring-1 ring-ink-100 sm:max-w-[75%] [&_li]:my-0.5 [&_ol]:ps-5 [&_p]:my-1.5 [&_ul]:list-disc [&_ul]:ps-5"
                             dir="auto">
                            {!! \Illuminate\Support\Str::markdown($m->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                        </div>
                    </div>
                @endif
            @endforeach

            {{-- Typing indicator while waiting for the model --}}
            <div wire:loading.flex wire:target="ask" class="items-start gap-2.5">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-ink-950"><x-ui.icon name="sparkles" class="h-4 w-4" /></div>
                <div class="flex gap-1 rounded-2xl bg-white px-4 py-3.5 ring-1 ring-ink-100">
                    <span class="h-2 w-2 animate-bounce rounded-full bg-ink-400"></span>
                    <span class="h-2 w-2 animate-bounce rounded-full bg-ink-400 [animation-delay:120ms]"></span>
                    <span class="h-2 w-2 animate-bounce rounded-full bg-ink-400 [animation-delay:240ms]"></span>
                </div>
            </div>
        </div>

        <form wire:submit="ask" class="border-t border-ink-100 bg-white p-3">
            @error('question')
                <p class="mb-2 text-xs font-medium text-red-600">
                    {{ $message }}
                    @if ($remaining === 0)
                        <a href="{{ route('member.upgrade', ['feature' => 'unlimited_assistant']) }}" wire:navigate class="font-bold underline">{{ __('pro.upgrade.go_pro') }}</a>
                    @endif
                </p>
            @enderror
            <div class="flex items-end gap-2">
                <textarea wire:model="question" rows="1" maxlength="1000" dir="auto"
                          x-data x-on:keydown.enter="if (! $event.shiftKey && window.innerWidth > 768) { $event.preventDefault(); $wire.ask() }"
                          x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 160) + 'px'"
                          placeholder="{{ __('pro.assistant.placeholder') }}" @disabled(! $configured || $remaining === 0)
                          class="block min-h-[44px] w-full resize-none rounded-xl border-ink-200 text-sm focus:border-brand-500 focus:ring-brand-500 disabled:bg-ink-50"></textarea>
                <x-ui.button type="submit" loading="ask" class="h-11 shrink-0 !px-4" :disabled="! $configured || $remaining === 0">
                    <x-ui.icon name="send" class="h-5 w-5 rtl:-scale-x-100" />
                </x-ui.button>
            </div>
            <p class="mt-2 text-[11px] text-ink-400">{{ __('pro.assistant.disclaimer') }}</p>
        </form>
    </section>
</div>
