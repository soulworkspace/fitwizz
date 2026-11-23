<div class="space-y-5">
    <x-ui.page-header :title="__('app.nav.reports')" :subtitle="__('app.reports.subtitle')" />

    <x-ui.card :title="__('app.reports.new')">
        <div class="flex flex-wrap items-end gap-3">
            <div class="w-44">
                <x-ui.select :label="__('app.reports.language')" model="locale" :options="['ar' => 'العربية', 'en' => 'English']" />
            </div>
            <x-ui.button wire:click="generate" loading="generate">
                <x-ui.icon name="file" class="h-4 w-4" />
                <span wire:loading.remove wire:target="generate">{{ __('app.reports.generate') }}</span>
                <span wire:loading wire:target="generate">{{ __('app.reports.generating') }}</span>
            </x-ui.button>
        </div>
        <p class="mt-3 text-xs text-slate-500">{{ __('app.reports.contents') }}</p>
    </x-ui.card>

    <x-ui.card :title="__('app.reports.history')">
        @forelse ($reports as $report)
            <div wire:key="rep-{{ $report->id }}" class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0">
                <div>
                    <div class="font-semibold text-slate-800" dir="ltr">{{ $report->generated_at->format('Y-m-d H:i') }}</div>
                    <div class="text-xs text-slate-500">{{ $report->locale === 'ar' ? 'العربية' : 'English' }}</div>
                </div>
                <div class="flex items-center gap-2">
                    {{-- Plain link: a file download must not go through wire:navigate --}}
                    <a href="{{ route('member.reports.download', $report) }}" class="inline-flex items-center gap-1 rounded-xl bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100">
                        <x-ui.icon name="download" class="h-4 w-4" /> PDF
                    </a>
                    <button type="button" wire:click="delete({{ $report->id }})" wire:confirm="{{ __('app.actions.confirm_delete') }}" class="text-slate-400 hover:text-red-600" aria-label="{{ __('app.actions.delete') }}">
                        <x-ui.icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        @empty
            <x-ui.empty :title="__('app.reports.empty')" icon="file" />
        @endforelse
    </x-ui.card>
</div>
