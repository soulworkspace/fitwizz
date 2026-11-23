{{-- Shared static-page body. Expects $key (lang/*/pages.php group). --}}
<article class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">{{ __("pages.$key.title") }}</h1>
    <p class="mt-2 text-sm text-slate-500">{{ __("pages.$key.intro") }}</p>

    <div class="mt-8 space-y-6">
        @foreach (__("pages.$key.sections") as $section)
            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-lg font-bold text-slate-900">{{ $section['title'] }}</h2>
                @foreach ((array) $section['body'] as $paragraph)
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $paragraph }}</p>
                @endforeach
                @if (! empty($section['list']))
                    <ul class="mt-2 list-disc space-y-1 ps-5 text-sm text-slate-600">
                        @foreach ($section['list'] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>

    <p class="mt-8 text-xs text-slate-400">{{ __('pages.updated', ['date' => '2026-11-22']) }}</p>
</article>
