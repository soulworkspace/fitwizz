<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Enums\PlanStatus;
use App\Enums\SessionPhase;
use App\Models\PlanDay;
use App\Models\PlanDayExercise;
use App\Models\Report;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\Education\NutritionGuideService;
use App\Services\Education\SupplementEducationService;
use App\Services\Progress\ConsistencyService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * Dated, reproducible PDF: the snapshot (already translated) is stored with the file,
 * so a report always reflects the data at generation time.
 */
final class ReportGenerator
{
    public function __construct(
        private readonly NutritionGuideService $nutrition,
        private readonly SupplementEducationService $supplements,
        private readonly ConsistencyService $consistency,
    ) {}

    /** @throws DomainException message is a translation key */
    public function generate(User $user, ?string $locale = null): Report
    {
        if (! class_exists(Mpdf::class)) {
            throw new DomainException('app.reports.pdf_missing');
        }

        $locale = in_array($locale ?? $user->locale, ['ar', 'en'], true) ? ($locale ?? $user->locale) : 'ar';

        $plan = $user->workoutPlans()
            ->where('status', PlanStatus::Active->value)
            ->withFullGraph()
            ->latest('id')
            ->first() ?? throw new DomainException('app.reports.no_plan');

        $previous = app()->getLocale();
        app()->setLocale($locale);
        try {
            $snapshot = $this->snapshot($user, $plan, $locale);
            $pdf = $this->render(view('pdf.report', ['s' => $snapshot])->render(), $locale, $snapshot['title']);
        } finally {
            app()->setLocale($previous);
        }

        $path = sprintf('reports/%d/fitwise-%s-%s.pdf', $user->id, $locale, now()->format('Ymd-His'));
        Storage::disk('local')->put($path, $pdf);

        return $user->reports()->create([
            'workout_plan_id' => $plan->id,
            'locale' => $locale,
            'disk' => 'local',
            'path' => $path,
            'snapshot' => $snapshot,
            'generated_at' => now(),
        ]);
    }

    /** @return array<string, mixed> */
    private function snapshot(User $user, WorkoutPlan $plan, string $locale): array
    {
        $user->loadMissing(['profile', 'preference', 'primaryGoal', 'latestScreening']);
        $profile = $user->profile;
        $screening = $user->latestScreening;
        $tz = $profile?->timezone ?? config('app.timezone');

        $days = $plan->days->map(fn (PlanDay $day): array => [
            'day' => __('app.days.' . $day->day_of_week),
            'type' => $day->type->label(),
            'focus' => $day->focus ? __('app.focus.' . $day->focus) : '',
            'minutes' => $day->target_minutes,
            'items' => $day->items->map(fn (PlanDayExercise $i): array => [
                'phase' => $i->phase->label(),
                'name' => $i->exercise->name($locale),
                'prescription' => $i->prescriptionLabel(),
                'rest' => $i->rest_sec ? $i->rest_sec . 's' : '—',
                'intensity' => $i->intensity ? __('app.intensity.' . $i->intensity) : '—',
                'substitute' => $i->substitute?->name($locale) ?? '—',
            ])->all(),
        ])->all();

        $cardio = $plan->days->flatMap(fn (PlanDay $day) => $day->items
            ->filter(fn (PlanDayExercise $i): bool => $i->phase === SessionPhase::Cardio)
            ->map(fn (PlanDayExercise $i): array => [
                'day' => __('app.days.' . $day->day_of_week),
                'name' => $i->exercise->name($locale),
                'prescription' => $i->prescriptionLabel(),
                'intensity' => __('app.intensity.' . $i->intensity),
            ]))->values()->all();

        $logs = $user->workoutLogs()->with('planDay')->withCount('sets')
            ->latest('performed_on')->limit(10)->get()
            ->map(fn ($log): array => [
                'date' => $log->performed_on->format('Y-m-d'),
                'focus' => $log->planDay?->focus ? __('app.focus.' . $log->planDay->focus) : '—',
                'duration' => $log->duration_min ? $log->duration_min . ' min' : '—',
                'rpe' => $log->rpe ?? '—',
                'sets' => $log->sets_count,
                'pain' => $log->pain_reported,
            ])->all();

        $records = $user->personalRecords()->with('exercise')->latest('achieved_on')->limit(12)->get()
            ->map(fn ($r): array => [
                'exercise' => $r->exercise->name($locale),
                'metric' => $r->metric->label(),
                'value' => rtrim(rtrim(number_format($r->value, 2, '.', ''), '0'), '.'),
                'date' => $r->achieved_on->format('Y-m-d'),
            ])->all();

        return [
            'title' => __('app.report.title'),
            'locale' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
            'generated_at' => CarbonImmutable::now($tz)->format('Y-m-d H:i'),
            'name' => $user->name,
            'profile' => [
                __('app.profile.age') => $profile?->age(),
                __('app.profile.height_cm') => $profile?->height_cm . ' cm',
                __('app.profile.weight_kg') => $profile?->weight_kg . ' kg',
                __('app.profile.bmi') => $profile?->bmi(),
                __('app.profile.activity_level') => $profile?->activity_level->label(),
                __('app.profile.experience_level') => $profile?->experience_level->label(),
                __('app.profile.training_location') => $profile?->training_location->label(),
                __('app.profile.equipment') => $profile?->equipment->map->label()->implode('، ') ?: __('app.profile.bodyweight_only'),
            ],
            'goal' => $plan->goal_type->label(),
            'safety' => [
                'risk' => $plan->risk_level->label(),
                'risk_value' => $plan->risk_level->value,
                'flags' => array_map(fn (string $f): string => __('safety.flags.' . $f), $screening?->flags ?? []),
                'screened_at' => $screening?->screened_at->format('Y-m-d'),
                'expires_at' => $screening?->expires_at->format('Y-m-d'),
                'cleared' => $screening?->isClinicianCleared() ?? false,
            ],
            'plan' => [
                'split' => $plan->split->label(),
                'starts_on' => $plan->starts_on->format('Y-m-d'),
                'review_on' => $plan->review_on->format('Y-m-d'),
                'timeline' => __('app.plan.timeline_range', ['min' => $plan->timeline_min_weeks, 'max' => $plan->timeline_max_weeks]),
                'review_every' => __('app.plan.review_every', ['weeks' => $plan->review_every_weeks]),
                'days' => $days,
                'skipped' => array_map(fn (string $p): string => __('enums.movement_pattern.' . $p), $plan->meta['skipped_patterns'] ?? []),
            ],
            'cardio' => $cardio,
            'nutrition' => $this->nutrition->forUser($user),
            'supplements' => $this->supplements->forUser($user),
            'consistency' => $this->consistency->summary($user),
            'logs' => $logs,
            'records' => $records,
        ];
    }

    private function render(string $html, string $locale, string $title): string
    {
        $tmp = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($tmp);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $tmp,
            'default_font' => 'dejavusans',
            'margin_top' => 14,
            'margin_bottom' => 16,
            'margin_left' => 12,
            'margin_right' => 12,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        $mpdf->SetTitle($title);
        $mpdf->SetAuthor('FITWISE');
        if ($locale === 'ar') {
            $mpdf->SetDirectionality('rtl');
        }
        $mpdf->SetFooter('FITWISE | {PAGENO} / {nbpg}');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }
}
