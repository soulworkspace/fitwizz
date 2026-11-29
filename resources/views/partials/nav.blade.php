@php
    $isCoach = auth()->user()?->isCoach() ?? false;
    $main = $isCoach
        ? [
            ['route' => 'coach.dashboard', 'path' => '/coach', 'icon' => 'user', 'label' => __('app.coach.clients')],
            ['route' => 'coach.profile', 'path' => '/coach/profile', 'icon' => 'shield', 'label' => __('app.coach_profile.nav')],
        ]
        : [
            ['route' => 'member.dashboard', 'path' => '/member', 'icon' => 'home', 'label' => __('app.nav.dashboard')],
            ['route' => 'member.plan', 'path' => '/member/plan', 'icon' => 'calendar', 'label' => __('app.nav.plan')],
            ['route' => 'member.progress', 'path' => '/member/progress', 'icon' => 'chart', 'label' => __('app.nav.progress')],
            ['route' => 'member.exercises', 'path' => '/member/exercises', 'icon' => 'dumbbell', 'label' => __('app.nav.exercises')],
        ];
    $more = $isCoach ? [] : [
        ['route' => 'member.coach', 'path' => '/member/coach', 'icon' => 'user', 'label' => __('app.nav.coach')],
        ['route' => 'member.chat', 'path' => '/member/chat', 'icon' => 'chat', 'label' => __('pro.nav.chat')],
        ['route' => 'member.assistant', 'path' => '/member/assistant', 'icon' => 'sparkles', 'label' => __('pro.nav.assistant')],
        ['route' => 'member.health', 'path' => '/member/health', 'icon' => 'heart', 'label' => __('pro.nav.health')],
        ['route' => 'member.nutrition', 'path' => '/member/nutrition', 'icon' => 'utensils', 'label' => __('ai.nav.nutrition')],
        ['route' => 'member.body-scan', 'path' => '/member/body-scan', 'icon' => 'camera', 'label' => __('ai.nav.body_scan')],
        ['route' => 'member.upgrade', 'path' => '/member/upgrade', 'icon' => 'star', 'label' => __('pro.nav.upgrade')],
        ['route' => 'member.learn', 'path' => '/member/learn', 'icon' => 'book', 'label' => __('app.nav.learn')],
        ['route' => 'member.reminders', 'path' => '/member/reminders', 'icon' => 'bell', 'label' => __('app.nav.reminders')],
        ['route' => 'member.reports', 'path' => '/member/reports', 'icon' => 'file', 'label' => __('app.nav.reports')],
        ['route' => 'member.safety', 'path' => '/member/safety', 'icon' => 'shield', 'label' => __('app.nav.safety')],
        ['route' => 'member.settings', 'path' => '/member/settings', 'icon' => 'user', 'label' => __('app.nav.settings')],
    ];
    $otherLocale = app()->getLocale() === 'ar' ? 'en' : 'ar';
    $home = $isCoach ? route('coach.dashboard') : route('member.dashboard');
@endphp

{{-- Persisted across wire:navigate; active state tracked client-side. --}}
<div x-data="{ path: location.pathname, sheet: false }"
     x-on:livewire:navigated.window="path = location.pathname; sheet = false">

    {{-- Desktop sidebar --}}
    <aside class="sticky top-0 hidden h-screen w-64 shrink-0 flex-col bg-ink-950 text-white md:flex">
        <a href="{{ $home }}" wire:navigate class="flex items-center gap-2.5 px-5 py-6 font-display text-2xl font-extrabold tracking-tight text-white">
            <img src="/icons/icon-192.png" alt="" class="h-8 w-8 rounded-lg"> FITWIZZ
        </a>
        <nav class="flex-1 space-y-1 overflow-y-auto px-3">
            @foreach (array_merge($main, $more) as $item)
                <a href="{{ route($item['route']) }}" wire:navigate.hover
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition"
                   :class="path === @js($item['path']) ? 'bg-brand-500 text-ink-950 shadow-glow' : 'text-ink-300 hover:bg-white/5 hover:text-white'">
                    <x-ui.icon :name="$item['icon']" class="h-5 w-5" />
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
        <div class="space-y-1 border-t border-white/10 p-3">
            <a href="{{ route('locale', $otherLocale) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-ink-300 hover:bg-white/5 hover:text-white">
                <x-ui.icon name="globe" class="h-5 w-5" /> {{ $otherLocale === 'en' ? 'English' : 'العربية' }}
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-ink-300 hover:bg-red-500/10 hover:text-red-300">
                    <x-ui.icon name="logout" class="h-5 w-5" /> {{ __('app.auth.logout') }}
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile bottom bar --}}
    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-white/10 bg-ink-950/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl md:hidden">
        <div class="grid {{ $isCoach ? 'grid-cols-3' : 'grid-cols-5' }}">
            @foreach ($main as $item)
                <a href="{{ route($item['route']) }}" wire:navigate
                   class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium"
                   :class="path === @js($item['path']) ? 'text-brand-400' : 'text-ink-400'">
                    <x-ui.icon :name="$item['icon']" class="h-6 w-6" />
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
            <button type="button" x-on:click="sheet = true" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium text-ink-400">
                <x-ui.icon name="menu" class="h-6 w-6" />
                <span>{{ __('app.nav.more') }}</span>
            </button>
        </div>
    </nav>

    {{-- Mobile "more" sheet --}}
    <div x-show="sheet" x-cloak class="fixed inset-0 z-50 md:hidden" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-slate-900/40" x-on:click="sheet = false" x-transition.opacity></div>
        <div class="absolute inset-x-0 bottom-0 rounded-t-3xl bg-white p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] shadow-xl" x-transition>
            <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-slate-200"></div>
            <div class="grid grid-cols-3 gap-2">
                @foreach ($more as $item)
                    <a href="{{ route($item['route']) }}" wire:navigate
                       class="flex flex-col items-center gap-1 rounded-2xl p-3 text-xs font-medium"
                       :class="path === @js($item['path']) ? 'bg-brand-50 text-brand-700' : 'bg-slate-50 text-slate-600'">
                        <x-ui.icon :name="$item['icon']" class="h-6 w-6" />
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <a href="{{ route('locale', $otherLocale) }}" class="flex flex-col items-center gap-1 rounded-2xl bg-slate-50 p-3 text-xs font-medium text-slate-600">
                    <x-ui.icon name="globe" class="h-6 w-6" /> {{ $otherLocale === 'en' ? 'English' : 'العربية' }}
                </a>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="w-full rounded-xl bg-red-50 py-2.5 text-sm font-semibold text-red-700">{{ __('app.auth.logout') }}</button>
            </form>
        </div>
    </div>
</div>
