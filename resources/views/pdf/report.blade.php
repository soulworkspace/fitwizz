<!DOCTYPE html>
<html lang="{{ $s['locale'] }}" dir="{{ $s['dir'] }}">
<head>
    <meta charset="utf-8">
    <title>{{ $s['title'] }}</title>
    <style>
        @page { size: A4; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { font-family: {!! config('fitwizz.pdf.font_stack') !!}; font-size: 9.5pt; margin: 0; color: #1e293b; line-height: 1.5; }
        h1 { font-size: 18pt; color: #047857; margin: 0 0 2mm; }
        h2 { font-size: 12pt; color: #065f46; border-bottom: 0.4mm solid #a7f3d0; padding-bottom: 1mm; margin: 6mm 0 2.5mm; }
        h3 { font-size: 10.5pt; margin: 4mm 0 1.5mm; color: #0f172a; }
        .muted { color: #64748b; font-size: 8.5pt; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 2mm; page-break-inside: auto; }
        tr, .box, .warn { page-break-inside: avoid; }
        thead { display: table-header-group; }
        h2, h3 { page-break-after: avoid; }
        th { background: #ecfdf5; color: #065f46; font-weight: bold; font-size: 8.5pt; padding: 1.5mm 2mm; border: 0.2mm solid #d1fae5; text-align: {{ $s['dir'] === 'rtl' ? 'right' : 'left' }}; }
        td { padding: 1.5mm 2mm; border: 0.2mm solid #e2e8f0; vertical-align: top; text-align: {{ $s['dir'] === 'rtl' ? 'right' : 'left' }}; }
        .kv td.k { width: 38%; color: #475569; background: #f8fafc; }
        .badge { padding: 0.5mm 2mm; border-radius: 2mm; font-weight: bold; }
        .clear { background: #d1fae5; color: #065f46; }
        .caution { background: #fef3c7; color: #92400e; }
        .referral { background: #fee2e2; color: #991b1b; }
        .box { border: 0.3mm solid #e2e8f0; background: #f8fafc; padding: 3mm; margin: 2mm 0; }
        .warn { border: 0.3mm solid #fecaca; background: #fef2f2; color: #991b1b; padding: 3mm; margin: 2mm 0; }
        .ltr { direction: ltr; unicode-bidi: embed; }
    </style>
</head>
<body>
    <table style="border: none; margin-bottom: 4mm;">
        <tr>
            <td style="border: none; padding: 0;">
                <h1>FITWIZZ</h1>
                <div style="font-size: 12pt; font-weight: bold;">{{ $s['title'] }}</div>
                <div class="muted">{{ $s['name'] }} · {{ __('app.report.generated_at') }}: <span class="ltr">{{ $s['generated_at'] }}</span></div>
            </td>
            <td style="border: none; padding: 0; width: 35%; text-align: {{ $s['dir'] === 'rtl' ? 'left' : 'right' }};">
                <div class="muted">{{ __('app.report.review_date') }}</div>
                <div style="font-size: 13pt; font-weight: bold; color: #047857;" class="ltr">{{ $s['plan']['review_on'] }}</div>
            </td>
        </tr>
    </table>

    {{-- 1. Profile & goal --}}
    <h2>1. {{ __('app.report.sections.profile') }}</h2>
    <table class="kv">
        @foreach ($s['profile'] as $label => $value)
            <tr><td class="k">{{ $label }}</td><td>{{ $value ?? '—' }}</td></tr>
        @endforeach
        <tr><td class="k">{{ __('app.report.goal') }}</td><td><strong>{{ $s['goal'] }}</strong></td></tr>
    </table>

    {{-- 2. Safety baseline --}}
    <h2>2. {{ __('app.report.sections.safety') }}</h2>
    <p>
        {{ __('app.plan.safety_level') }}:
        <span class="badge {{ $s['safety']['risk_value'] }}">{{ $s['safety']['risk'] }}</span>
        @if ($s['safety']['cleared']) · {{ __('app.safety.cleared') }} @endif
    </p>
    <p class="muted">{{ __('app.safety.screened_on') }} <span class="ltr">{{ $s['safety']['screened_at'] ?? '—' }}</span> · {{ __('app.safety.expires_on') }} <span class="ltr">{{ $s['safety']['expires_at'] ?? '—' }}</span></p>
    @if ($s['safety']['flags'])
        <ul>@foreach ($s['safety']['flags'] as $flag)<li>{{ $flag }}</li>@endforeach</ul>
    @else
        <p>{{ __('app.report.no_flags') }}</p>
    @endif

    {{-- 3. Weekly plan --}}
    <h2>3. {{ __('app.report.sections.plan') }}</h2>
    <div class="box">
        <strong>{{ $s['plan']['split'] }}</strong> · {{ __('app.plan.starts_on') }} <span class="ltr">{{ $s['plan']['starts_on'] }}</span><br>
        {{ __('app.plan.timeline') }}: {{ $s['plan']['timeline'] }} · {{ $s['plan']['review_every'] }}
    </div>
    @if ($s['plan']['skipped'])
        <p class="muted">{{ __('app.plan.skipped', ['list' => implode('، ', $s['plan']['skipped'])]) }}</p>
    @endif

    @foreach ($s['plan']['days'] as $day)
        <h3>{{ $day['day'] }} — {{ $day['type'] }}@if ($day['focus']) ({{ $day['focus'] }})@endif @if ($day['minutes'])<span class="muted"> · {{ __('app.prefs.minutes', ['n' => $day['minutes']]) }}</span>@endif</h3>
        @if ($day['items'])
            <table>
                <thead>
                    <tr>
                        <th style="width: 14%;">{{ __('app.report.cols.phase') }}</th>
                        <th>{{ __('app.report.cols.exercise') }}</th>
                        <th style="width: 15%;">{{ __('app.report.cols.dose') }}</th>
                        <th style="width: 9%;">{{ __('app.report.cols.rest') }}</th>
                        <th style="width: 16%;">{{ __('app.report.cols.intensity') }}</th>
                        <th style="width: 20%;">{{ __('app.report.cols.substitute') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($day['items'] as $item)
                        <tr>
                            <td>{{ $item['phase'] }}</td>
                            <td>{{ $item['name'] }}</td>
                            <td class="ltr">{{ $item['prescription'] }}</td>
                            <td class="ltr">{{ $item['rest'] }}</td>
                            <td>{{ $item['intensity'] }}</td>
                            <td>{{ $item['substitute'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">{{ __('app.dashboard.rest_text') }}</p>
        @endif
    @endforeach

    {{-- 4. Cardio --}}
    <h2>4. {{ __('app.report.sections.cardio') }}</h2>
    @if ($s['cardio'])
        <table>
            <thead><tr><th>{{ __('app.report.cols.day') }}</th><th>{{ __('app.report.cols.exercise') }}</th><th>{{ __('app.report.cols.dose') }}</th><th>{{ __('app.report.cols.intensity') }}</th></tr></thead>
            <tbody>
                @foreach ($s['cardio'] as $c)
                    <tr><td>{{ $c['day'] }}</td><td>{{ $c['name'] }}</td><td class="ltr">{{ $c['prescription'] }}</td><td>{{ $c['intensity'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">—</p>
    @endif
    <p class="muted">{{ __('app.report.cardio_note') }}</p>

    {{-- 5. Nutrition & hydration --}}
    <h2>5. {{ __('app.report.sections.nutrition') }}</h2>
    @php $n = $s['nutrition']; @endphp
    @if ($n['numeric'])
        <table class="kv">
            <tr><td class="k">{{ __('learn.nutrition.protein.title') }}</td><td class="ltr">{{ $n['protein_g'][0] }}–{{ $n['protein_g'][1] }} g / day</td></tr>
            <tr><td class="k">{{ __('learn.hydration.daily') }}</td><td class="ltr">{{ number_format($n['water_ml'][0] / 1000, 1) }}–{{ number_format($n['water_ml'][1] / 1000, 1) }} L / day</td></tr>
            <tr><td class="k">{{ __('learn.hydration.training') }}</td><td class="ltr">+{{ $n['training_extra_ml'][0] }}–{{ $n['training_extra_ml'][1] }} ml / h</td></tr>
        </table>
    @else
        <div class="warn">{{ __('learn.nutrition.restricted', ['reasons' => collect($n['restricted_reasons'])->map(fn ($r) => __('supplements.reasons.' . $r))->implode('، ')]) }}</div>
    @endif
    <p><strong>{{ __('learn.nutrition.goal_focus') }}:</strong> {{ __('learn.nutrition.focus.' . $n['goal']) }}</p>
    <ul>@foreach (__('learn.nutrition.plate.items') as $line)<li>{{ $line }}</li>@endforeach</ul>
    <p class="muted">{{ __('app.prefs.diet_type') }}: {{ __('app.diets.' . $n['diet_type']) }} · {{ __('app.prefs.allergies') }}: {{ $n['allergies'] ? implode('، ', $n['allergies']) : '—' }} · {{ __('app.prefs.avoided_foods') }}: {{ $n['avoided_foods'] ? implode('، ', $n['avoided_foods']) : '—' }}</p>
    <p class="muted">{{ __('learn.nutrition.disclaimer') }}</p>

    {{-- 6. Supplements (education only) --}}
    <h2>6. {{ __('app.report.sections.supplements') }}</h2>
    <div class="warn">{{ __('supplements.disclaimer') }}</div>
    @foreach ($s['supplements'] as $sup)
        <p><strong>{{ $sup['title'] }}:</strong> {{ $sup['summary'] }} <span class="muted">{{ __('supplements.labels.cautions') }}: {{ $sup['cautions'] }}</span></p>
    @endforeach
    @if ($s['supplements'] && $s['supplements'][0]['clinician_warning'])
        <div class="warn">{{ __('supplements.clinician_warning') }}</div>
    @endif

    {{-- 7. Recovery --}}
    <h2>7. {{ __('app.report.sections.recovery') }}</h2>
    @foreach (['rest', 'sleep', 'mobility', 'deload'] as $k)
        <p><strong>{{ __('learn.recovery.' . $k . '.title') }}:</strong> {{ __('learn.recovery.' . $k . '.body') }}</p>
    @endforeach
    <div class="warn">
        <strong>{{ __('learn.red_flags.title') }}</strong>
        <ul>@foreach (__('learn.red_flags.items') as $flag)<li>{{ $flag }}</li>@endforeach</ul>
    </div>

    {{-- 8. Log & progress --}}
    <h2>8. {{ __('app.report.sections.log') }}</h2>
    <p>{{ __('app.progress.streak_weeks') }}: <strong>{{ $s['consistency']['streak_weeks'] }}</strong> · {{ __('app.progress.last_28') }}: <strong>{{ $s['consistency']['last_28_days'] }}</strong> · {{ __('app.progress.total') }}: <strong>{{ $s['consistency']['total'] }}</strong></p>
    @if ($s['logs'])
        <table>
            <thead><tr><th>{{ __('app.progress.date') }}</th><th>{{ __('app.report.cols.focus') }}</th><th>{{ __('app.workout.duration_min') }}</th><th>RPE</th><th>{{ __('app.report.cols.sets') }}</th><th>{{ __('app.progress.pain') }}</th></tr></thead>
            <tbody>
                @foreach ($s['logs'] as $l)
                    <tr><td class="ltr">{{ $l['date'] }}</td><td>{{ $l['focus'] }}</td><td>{{ $l['duration'] }}</td><td>{{ $l['rpe'] }}</td><td>{{ $l['sets'] }}</td><td>{{ $l['pain'] ? '⚠' : '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">{{ __('app.progress.no_history') }}</p>
    @endif
    @if ($s['records'])
        <h3>{{ __('app.progress.records') }}</h3>
        <table>
            <thead><tr><th>{{ __('app.report.cols.exercise') }}</th><th>{{ __('app.report.cols.metric') }}</th><th>{{ __('app.report.cols.value') }}</th><th>{{ __('app.progress.date') }}</th></tr></thead>
            <tbody>
                @foreach ($s['records'] as $r)
                    <tr><td>{{ $r['exercise'] }}</td><td>{{ $r['metric'] }}</td><td class="ltr">{{ $r['value'] }}</td><td class="ltr">{{ $r['date'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- 9. Review --}}
    <h2>9. {{ __('app.report.sections.review') }}</h2>
    <div class="box">{{ __('app.report.review_text', ['date' => $s['plan']['review_on']]) }}</div>

    <p class="muted" style="margin-top: 6mm;">{{ __('app.disclaimer') }}</p>
</body>
</html>
