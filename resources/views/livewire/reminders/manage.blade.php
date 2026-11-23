<div class="space-y-5">
    <x-ui.page-header :title="__('app.nav.reminders')" :subtitle="__('app.reminders.subtitle')" />

    <x-ui.card :title="__('app.reminders.new')">
        <form wire:submit="add" class="space-y-4" novalidate>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.select :label="__('app.reminders.type')" model="type" :options="\App\Enums\ReminderType::options()" />
                <x-ui.input :label="__('app.reminders.time')" model="time" type="time" dir="ltr" />
            </div>
            <x-ui.chip-group :label="__('app.reminders.days')" model="days"
                :options="collect(range(1, 7))->mapWithKeys(fn ($d) => [(string) $d => __('app.days_short.' . $d)])->all()" />
            <x-ui.button type="submit" loading="add"><x-ui.icon name="plus" class="h-4 w-4" /> {{ __('app.reminders.add') }}</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card :title="__('app.reminders.list')" :subtitle="__('app.reminders.delivery_note')">
        @forelse ($reminders as $r)
            <div wire:key="r-{{ $r->id }}" class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0">
                <div class="{{ $r->is_active ? '' : 'opacity-50' }}">
                    <div class="font-semibold text-slate-800">{{ $r->type->label() }} · <span dir="ltr">{{ substr($r->time_of_day, 0, 5) }}</span></div>
                    <div class="text-xs text-slate-500">
                        {{ count($r->days) === 7 ? __('app.reminders.every_day') : collect($r->days)->map(fn ($d) => __('app.days_short.' . $d))->implode('، ') }}
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" wire:click="toggle({{ $r->id }})" role="switch" aria-checked="{{ $r->is_active ? 'true' : 'false' }}"
                        class="relative h-6 w-11 rounded-full transition {{ $r->is_active ? 'bg-brand-600' : 'bg-slate-300' }}">
                        <span class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $r->is_active ? 'start-[1.375rem]' : 'start-0.5' }}"></span>
                        <span class="sr-only">{{ __('app.reminders.toggle') }}</span>
                    </button>
                    <button type="button" wire:click="delete({{ $r->id }})" wire:confirm="{{ __('app.actions.confirm_delete') }}" class="text-slate-400 hover:text-red-600" aria-label="{{ __('app.actions.delete') }}">
                        <x-ui.icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        @empty
            <x-ui.empty :title="__('app.reminders.empty')" icon="bell" />
        @endforelse
    </x-ui.card>
</div>
