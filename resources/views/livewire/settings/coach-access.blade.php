<div>
    <x-ui.card :title="__('app.coach_access.title')" :subtitle="__('app.coach_access.subtitle')">
        <form wire:submit="grant" class="space-y-3" novalidate>
            <x-ui.input :label="__('app.my_coach.identifier')" model="identifier" dir="ltr" autocomplete="off" :hint="__('app.my_coach.identifier_hint')" />
            <x-ui.chip-group :label="__('app.coach_access.what_to_share')" model="scopes"
                :options="collect(\App\Models\CoachClientLink::SCOPES)->mapWithKeys(fn ($s) => [$s => __('app.coach_access.scope.' . $s)])->all()" />
            <x-ui.button type="submit" loading="grant">{{ __('app.coach_access.grant') }}</x-ui.button>
        </form>

        @if ($links->isNotEmpty())
            <ul class="mt-4 divide-y divide-slate-100">
                @foreach ($links as $link)
                    <li wire:key="ca-{{ $link->id }}" class="flex items-center justify-between gap-3 py-2.5 text-sm">
                        <div>
                            <div class="font-semibold text-slate-800">{{ $link->coach->name }}</div>
                            <div class="text-xs text-slate-500">{{ collect($link->scopes)->map(fn ($s) => __('app.coach_access.scope.' . $s))->implode('، ') }}</div>
                        </div>
                        <x-ui.button variant="ghost" class="!px-2 !py-1 text-xs text-red-600" wire:click="revoke({{ $link->id }})"
                            wire:confirm="{{ __('app.coach_access.revoke_confirm') }}">{{ __('app.coach_access.revoke') }}</x-ui.button>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>
