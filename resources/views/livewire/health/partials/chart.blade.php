{{--
    Dependency-free SVG chart.
    @param list<string> $labels
    @param list<array{values: list<int|float|null>, color: string, name: string}> $series   (line mode supports several)
    @param string $mode 'bar' | 'line'
    @param float|null $goal  dashed reference line
    @param float|null $min / $max  y-axis bounds
    @param string $unit
--}}
@php
    $W = 640; $H = 220; $padL = 36; $padR = 10; $padT = 12; $padB = 26;
    $all = collect($series)->flatMap(fn ($s) => $s['values'])->filter(fn ($v) => $v !== null);
    $yMin = $min ?? 0;
    $yMax = max($max ?? 0, (float) ($all->max() ?? 0), (float) ($goal ?? 0)) ?: 1;
    $yMax = $yMax * 1.08;
    $n = max(1, count($labels));
    $plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;
    $x = fn (int $i) => $padL + ($n === 1 ? $plotW / 2 : $i * $plotW / ($n - 1));
    $xb = fn (int $i) => $padL + ($i + 0.5) * $plotW / $n;
    $y = fn ($v) => $padT + $plotH - (($v - $yMin) / max(0.0001, $yMax - $yMin)) * $plotH;
    $every = max(1, (int) ceil($n / 8));
    $ticks = collect(range(0, 4))->map(fn ($k) => $yMin + ($yMax - $yMin) * $k / 4);
    $empty = $all->isEmpty();
@endphp

<div class="relative" dir="ltr">
    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" role="img" aria-label="{{ $title ?? '' }}">
        @foreach ($ticks as $t)
            <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $y($t) }}" y2="{{ $y($t) }}" stroke="currentColor" class="text-ink-100" stroke-width="1" />
            <text x="{{ $padL - 6 }}" y="{{ $y($t) + 3 }}" text-anchor="end" class="fill-ink-400" font-size="10">{{ $t >= 1000 ? round($t / 1000, 1) . 'k' : round($t, $t < 10 ? 1 : 0) }}</text>
        @endforeach

        @foreach ($labels as $i => $label)
            @if ($i % $every === 0 || $i === $n - 1)
                <text x="{{ $mode === 'bar' ? $xb($i) : $x($i) }}" y="{{ $H - 8 }}" text-anchor="middle" class="fill-ink-400" font-size="10">{{ $label }}</text>
            @endif
        @endforeach

        @if ($goal)
            <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $y($goal) }}" y2="{{ $y($goal) }}" stroke="currentColor" class="text-brand-500" stroke-width="1.5" stroke-dasharray="5 4" />
        @endif

        @if ($mode === 'bar')
            @php $s = $series[0]; $bw = max(3, $plotW / $n * 0.62); @endphp
            @foreach ($s['values'] as $i => $v)
                @if ($v)
                    <rect x="{{ $xb($i) - $bw / 2 }}" y="{{ $y($v) }}" width="{{ $bw }}" height="{{ max(1, $padT + $plotH - $y($v)) }}" rx="3"
                          class="{{ $goal && $v >= $goal ? 'fill-brand-500' : $s['color'] }}"><title>{{ $labels[$i] }}: {{ $v }} {{ $unit ?? '' }}</title></rect>
                @endif
            @endforeach
        @else
            @foreach ($series as $s)
                @php
                    $pts = collect($s['values'])->map(fn ($v, $i) => $v === null ? null : [$x($i), $y($v), $v, $i])->filter()->values();
                @endphp
                @if ($pts->count() > 1)
                    <polyline fill="none" stroke="currentColor" class="{{ $s['color'] }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"
                              points="{{ $pts->map(fn ($p) => round($p[0], 1) . ',' . round($p[1], 1))->implode(' ') }}" />
                @endif
                @foreach ($pts as $p)
                    <circle cx="{{ round($p[0], 1) }}" cy="{{ round($p[1], 1) }}" r="3.5" fill="white" stroke="currentColor" class="{{ $s['color'] }}" stroke-width="2"><title>{{ $s['name'] }} · {{ $labels[$p[3]] }}: {{ $p[2] }} {{ $unit ?? '' }}</title></circle>
                @endforeach
            @endforeach
        @endif
    </svg>
    @if ($empty)
        <div class="absolute inset-0 grid place-items-center text-xs font-medium text-ink-400">{{ __('pro.health.no_data') }}</div>
    @endif
</div>
