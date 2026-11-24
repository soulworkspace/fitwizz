<div class="rounded-2xl bg-ink-50 p-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-sm font-bold text-ink-900">{{ $existing ? __('pro.reviews.your_review') : __('pro.reviews.rate_coach') }}</h3>
        @if ($existing && ! $editing)
            <div class="flex gap-3 text-xs font-semibold">
                <button type="button" wire:click="$set('editing', true)" class="text-brand-700 hover:underline">{{ __('pro.reviews.edit') }}</button>
                <button type="button" wire:click="delete" wire:confirm="{{ __('app.actions.confirm_delete') }}" class="text-red-600 hover:underline">{{ __('app.actions.delete') }}</button>
            </div>
        @endif
    </div>

    <div class="mt-2 flex items-center gap-1" dir="ltr" x-data="{ hover: 0 }" x-on:mouseleave="hover = 0">
        @foreach (range(1, 5) as $s)
            <button type="button" wire:click="setRating({{ $s }})" x-on:mouseenter="hover = {{ $s }}"
                    @disabled($existing && ! $editing)
                    class="p-0.5 transition active:scale-90 disabled:cursor-default"
                    aria-label="{{ trans_choice('pro.reviews.stars', $s, ['n' => $s]) }}">
                <svg viewBox="0 0 24 24" class="h-7 w-7"
                     :class="(hover || {{ $rating }}) >= {{ $s }} ? 'fill-amber-400 text-amber-400' : 'fill-transparent text-ink-300'"
                     stroke="currentColor" stroke-width="1.6" stroke-linejoin="round">
                    <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9L12 3Z" />
                </svg>
            </button>
        @endforeach
    </div>
    @error('rating')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror

    @if (! $existing || $editing)
        <form wire:submit="save" class="mt-3 space-y-2">
            <textarea wire:model="comment" rows="3" maxlength="1000" placeholder="{{ __('pro.reviews.comment_placeholder') }}"
                      class="block w-full rounded-xl border-ink-200 text-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
            @error('comment')<p class="text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            <x-ui.button type="submit" loading="save">{{ __('pro.reviews.submit') }}</x-ui.button>
        </form>
    @elseif ($existing->comment)
        <p class="mt-2 whitespace-pre-line text-sm text-ink-700">{{ $existing->comment }}</p>
    @endif

    @if ($recent->isNotEmpty())
        <div class="mt-4 space-y-2 border-t border-ink-200 pt-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-500">{{ __('pro.reviews.others') }}</p>
            @foreach ($recent as $r)
                <div class="text-sm">
                    <span class="font-semibold text-ink-800">{{ \Illuminate\Support\Str::of($r->member?->name)->before(' ') }}</span>
                    <span class="text-amber-500" dir="ltr">{{ str_repeat('★', $r->rating) }}<span class="text-ink-300">{{ str_repeat('★', 5 - $r->rating) }}</span></span>
                    @if ($r->comment)<p class="text-ink-600">{{ \Illuminate\Support\Str::limit($r->comment, 160) }}</p>@endif
                </div>
            @endforeach
        </div>
    @endif
</div>
