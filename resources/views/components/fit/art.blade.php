{{-- Original vector gym art (no external assets). name: hero|strength|cardio|mobility|recovery|coach --}}
@props(['name' => 'hero'])
@php $id = 'fa' . substr(md5($name . uniqid('', true)), 0, 6); @endphp
<svg viewBox="0 0 600 600" {{ $attributes->class('h-full w-full') }} fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" preserveAspectRatio="xMidYMid slice">
    <defs>
        <radialGradient id="{{ $id }}g" cx="50%" cy="45%" r="60%">
            <stop offset="0" stop-color="#10b981" stop-opacity=".45"/>
            <stop offset="1" stop-color="#122822" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="{{ $id }}p" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#34d399"/>
            <stop offset="1" stop-color="#047857"/>
        </linearGradient>
        <linearGradient id="{{ $id }}m" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#e3ebe8"/>
            <stop offset="1" stop-color="#6f8a81"/>
        </linearGradient>
        <filter id="{{ $id }}f" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="6"/></filter>
        <pattern id="{{ $id }}d" width="24" height="24" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.4" fill="#fff" fill-opacity=".08"/></pattern>
    </defs>

    <rect width="600" height="600" fill="url(#{{ $id }}d)"/>
    <circle cx="300" cy="280" r="300" fill="url(#{{ $id }}g)"/>

    @switch($name)
        @case('strength')
            {{-- Kettlebell --}}
            <path d="M232 236c0-46 30-76 68-76s68 30 68 76" stroke="url(#{{ $id }}m)" stroke-width="30" stroke-linecap="round"/>
            <circle cx="300" cy="350" r="128" fill="url(#{{ $id }}p)"/>
            <ellipse cx="258" cy="300" rx="34" ry="52" fill="#fff" fill-opacity=".18" transform="rotate(-24 258 300)"/>
            <text x="300" y="380" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif" font-weight="800" font-size="86" fill="#122822" fill-opacity=".55">24</text>
            {{-- Dumbbell --}}
            <g transform="rotate(-18 470 500)">
                <rect x="380" y="488" width="180" height="16" rx="8" fill="url(#{{ $id }}m)"/>
                <rect x="392" y="458" width="26" height="76" rx="8" fill="#e3ebe8"/><rect x="522" y="458" width="26" height="76" rx="8" fill="#e3ebe8"/>
                <rect x="418" y="468" width="16" height="56" rx="6" fill="#9fb3ac"/><rect x="506" y="468" width="16" height="56" rx="6" fill="#9fb3ac"/>
            </g>
            @break

        @case('cardio')
            {{-- Running track --}}
            @foreach ([0, 36, 72, 108] as $i => $o)
                <ellipse cx="300" cy="330" rx="{{ 250 - $o }}" ry="{{ 150 - $o * .6 }}" stroke="#fff" stroke-opacity="{{ .22 - $i * .04 }}" stroke-width="2" stroke-dasharray="{{ $i === 0 ? '0' : '10 12' }}"/>
            @endforeach
            <path d="M40 330h120l26-70 32 150 30-190 34 220 26-110h292" stroke="#34d399" stroke-width="16" stroke-linejoin="round" stroke-linecap="round" filter="url(#{{ $id }}f)" opacity=".7"/>
            <path d="M40 330h120l26-70 32 150 30-190 34 220 26-110h292" stroke="#a7f3d0" stroke-width="6" stroke-linejoin="round" stroke-linecap="round"/>
            <circle cx="474" cy="330" r="14" fill="#10b981"/><circle cx="474" cy="330" r="30" stroke="#10b981" stroke-opacity=".5" stroke-width="3"/>
            <text x="300" y="150" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif" font-weight="800" font-size="72" fill="#fff" fill-opacity=".9">148 <tspan font-size="34" fill="#34d399">BPM</tspan></text>
            @break

        @case('mobility')
            {{-- Range-of-motion arcs --}}
            @foreach ([220, 170, 120, 70] as $i => $r)
                <path d="M{{ 300 - $r }} 360a{{ $r }} {{ $r }} 0 0 1 {{ $r * 2 }} 0" stroke="{{ $i % 2 ? '#a7f3d0' : '#10b981' }}" stroke-opacity="{{ .9 - $i * .15 }}" stroke-width="{{ 18 - $i * 3 }}" stroke-linecap="round" stroke-dasharray="{{ $i === 0 ? '1 0' : '2 18' }}"/>
            @endforeach
            <line x1="300" y1="360" x2="{{ 300 + 210 * cos(deg2rad(-35)) }}" y2="{{ 360 + 210 * sin(deg2rad(-35)) }}" stroke="#fff" stroke-width="8" stroke-linecap="round"/>
            <circle cx="300" cy="360" r="16" fill="#fff"/>
            <circle cx="{{ 300 + 210 * cos(deg2rad(-35)) }}" cy="{{ 360 + 210 * sin(deg2rad(-35)) }}" r="20" fill="#34d399"/>
            <text x="300" y="470" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif" font-weight="800" font-size="64" fill="#fff" fill-opacity=".85">145°</text>
            @break

        @case('recovery')
            <path d="M380 150a140 140 0 1 0 96 240 120 120 0 1 1-96-240Z" fill="url(#{{ $id }}m)" opacity=".9"/>
            @foreach ([0, 1, 2] as $i)
                <path d="M60 {{ 430 + $i * 40 }}c40-24 80-24 120 0s80 24 120 0 80-24 120 0 80 24 120 0" stroke="#34d399" stroke-opacity="{{ .9 - $i * .25 }}" stroke-width="8" stroke-linecap="round"/>
            @endforeach
            <path d="M190 150c0 0-46 58-46 92a46 46 0 0 0 92 0c0-34-46-92-46-92Z" fill="url(#{{ $id }}p)"/>
            <text x="420" y="330" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif" font-weight="800" font-size="56" fill="#fff" fill-opacity=".9">8h</text>
            @break

        @case('coach')
            {{-- Stopwatch --}}
            <rect x="282" y="96" width="36" height="40" rx="8" fill="#e3ebe8"/>
            <circle cx="300" cy="330" r="190" fill="#173129" stroke="url(#{{ $id }}m)" stroke-width="18"/>
            <circle cx="300" cy="330" r="150" stroke="#10b981" stroke-width="22" stroke-dasharray="700 1000" stroke-linecap="round" transform="rotate(-90 300 330)"/>
            @for ($t = 0; $t < 12; $t++)
                <line x1="300" y1="190" x2="300" y2="{{ $t % 3 ? 202 : 214 }}" stroke="#fff" stroke-opacity=".6" stroke-width="4" transform="rotate({{ $t * 30 }} 300 330)"/>
            @endfor
            <line x1="300" y1="330" x2="392" y2="262" stroke="#34d399" stroke-width="10" stroke-linecap="round"/>
            <circle cx="300" cy="330" r="14" fill="#fff"/>
            @break

        @default
            {{-- Hero: loaded barbell + activity rings + heart-rate trace --}}
            @foreach ([[150, '#10b981', 300], [118, '#34d399', 230], [86, '#a7f3d0', 170]] as [$r, $c, $len])
                <circle cx="430" cy="160" r="{{ $r / 1.6 }}" stroke="{{ $c }}" stroke-opacity=".18" stroke-width="16"/>
                <circle cx="430" cy="160" r="{{ $r / 1.6 }}" stroke="{{ $c }}" stroke-width="16" stroke-linecap="round" stroke-dasharray="{{ $len }} 1000" transform="rotate(-90 430 160)"/>
            @endforeach

            <g transform="rotate(-8 300 330)">
                <rect x="20" y="320" width="560" height="18" rx="9" fill="url(#{{ $id }}m)"/>
                @foreach ([[60, 70, 190, '#10b981'], [104, 34, 150, '#e3ebe8'], [140, 24, 120, '#34d399']] as [$x, $w, $h, $fill])
                    <rect x="{{ $x }}" y="{{ 329 - $h / 2 }}" width="{{ $w }}" height="{{ $h }}" rx="12" fill="{{ $fill }}"/>
                    <rect x="{{ 600 - $x - $w }}" y="{{ 329 - $h / 2 }}" width="{{ $w }}" height="{{ $h }}" rx="12" fill="{{ $fill }}"/>
                @endforeach
                <rect x="170" y="312" width="16" height="34" rx="4" fill="#fff"/><rect x="414" y="312" width="16" height="34" rx="4" fill="#fff"/>
                <text x="95" y="338" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif" font-weight="800" font-size="28" fill="#122822" fill-opacity=".6" transform="rotate(90 95 330)">20KG</text>
            </g>

            <path d="M0 500h170l22-52 28 104 26-150 30 170 22-72h302" stroke="#34d399" stroke-width="14" stroke-linejoin="round" stroke-linecap="round" filter="url(#{{ $id }}f)" opacity=".6"/>
            <path d="M0 500h170l22-52 28 104 26-150 30 170 22-72h302" stroke="#a7f3d0" stroke-width="5" stroke-linejoin="round" stroke-linecap="round"/>
    @endswitch
</svg>
