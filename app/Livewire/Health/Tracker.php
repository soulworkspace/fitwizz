<?php

declare(strict_types=1);

namespace App\Livewire\Health;

use App\Livewire\Concerns\InteractsWithUser;
use App\Models\BloodPressureReading;
use App\Models\SleepLog;
use App\Models\WaterIntake;
use App\Services\Billing\Entitlements;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/** Daily biometrics: hydration counter, blood pressure (with alerts) and sleep / recovery, plus trend charts. */
#[Layout('layouts.app')]
final class Tracker extends Component
{
    use InteractsWithUser;

    public ?int $customMl = null;

    public ?int $systolic = null;

    public ?int $diastolic = null;

    public ?int $pulse = null;

    public string $bpNote = '';

    public ?float $sleepHours = null;

    public int $sleepQuality = 3;

    public int $recovery = 3;

    public string $sleptOn = '';

    /** Range shown in charts (clamped to what the tier allows). */
    public int $range = 7;

    public function mount(): void
    {
        $this->sleptOn = $this->today()->toDateString();
        $last = $this->user()->sleepLogs()->whereDate('slept_on', $this->sleptOn)->first();
        if ($last) {
            $this->sleepHours = $last->hours;
            $this->sleepQuality = $last->quality;
            $this->recovery = $last->recovery;
        }
    }

    /** Voice coach saved water / sleep / pressure: just re-render. */
    #[On('ai-data-saved')]
    public function refreshFromVoice(): void {}

    private function today(): CarbonImmutable
    {
        return $this->localNow()->startOfDay();
    }

    /* ----------------------------- Water ----------------------------- */

    public function addWater(int $ml): void
    {
        if ($ml < 50 || $ml > 2000) {
            return;
        }

        $todayTotal = $this->waterToday();
        if ($todayTotal + $ml > 10000) {
            $this->toast(__('pro.health.water_cap'), 'error');

            return;
        }

        $this->user()->waterIntakes()->create(['consumed_on' => $this->today()->toDateString(), 'amount_ml' => $ml]);

        $goal = WaterIntake::dailyGoalFor($this->user());
        if ($todayTotal < $goal && $todayTotal + $ml >= $goal) {
            $this->toast(__('pro.health.water_goal_reached'));
        }
    }

    public function addCustomWater(): void
    {
        $this->validate(['customMl' => ['required', 'integer', 'min:50', 'max:2000']], [], ['customMl' => __('pro.health.amount_ml')]);
        $this->addWater((int) $this->customMl);
        $this->reset('customMl');
    }

    public function undoWater(): void
    {
        $this->user()->waterIntakes()
            ->whereDate('consumed_on', $this->today()->toDateString())
            ->latest('id')->first()?->delete();
    }

    private function waterToday(): int
    {
        return (int) $this->user()->waterIntakes()->whereDate('consumed_on', $this->today()->toDateString())->sum('amount_ml');
    }

    /* ------------------------- Blood pressure ------------------------- */

    public function saveBloodPressure(): void
    {
        $this->validate([
            'systolic' => ['required', 'integer', 'min:60', 'max:260'],
            'diastolic' => ['required', 'integer', 'min:30', 'max:180', 'lt:systolic'],
            'pulse' => ['nullable', 'integer', 'min:30', 'max:220'],
            'bpNote' => ['nullable', 'string', 'max:255'],
        ], [], [
            'systolic' => __('pro.health.systolic'), 'diastolic' => __('pro.health.diastolic'),
            'pulse' => __('pro.health.pulse'), 'bpNote' => __('pro.health.note'),
        ]);

        $reading = $this->user()->bloodPressureReadings()->create([
            'systolic' => $this->systolic,
            'diastolic' => $this->diastolic,
            'pulse' => $this->pulse,
            'note' => $this->bpNote ?: null,
            'measured_at' => now(),
        ]);

        $this->reset('systolic', 'diastolic', 'pulse', 'bpNote');

        if ($reading->isAlert()) {
            $this->toast(__('pro.health.bp_alert.' . $reading->category), 'error');
        } else {
            $this->toast(__('pro.health.saved'));
        }
    }

    public function deleteReading(int $id): void
    {
        $this->user()->bloodPressureReadings()->whereKey($id)->delete();
    }

    /* ------------------------------ Sleep ------------------------------ */

    public function saveSleep(): void
    {
        $this->validate([
            'sleepHours' => ['required', 'numeric', 'min:0', 'max:24'],
            'sleepQuality' => ['required', 'integer', 'between:1,5'],
            'recovery' => ['required', 'integer', 'between:1,5'],
            'sleptOn' => ['required', 'date', 'before_or_equal:' . $this->today()->toDateString(), 'after:' . $this->today()->subDays(30)->toDateString()],
        ], [], [
            'sleepHours' => __('pro.health.sleep_hours'), 'sleepQuality' => __('pro.health.sleep_quality'),
            'recovery' => __('pro.health.recovery'), 'sleptOn' => __('pro.health.date'),
        ]);

        // whereDate: date columns are stored differently by SQLite and MySQL.
        $log = $this->user()->sleepLogs()->whereDate('slept_on', $this->sleptOn)->first() ?? new SleepLog();
        $log->forceFill(['user_id' => $this->user()->id]);
        $log->fill([
            'slept_on' => $this->sleptOn,
            'hours' => round((float) $this->sleepHours, 2),
            'quality' => $this->sleepQuality,
            'recovery' => $this->recovery,
        ])->save();

        $this->toast(__('pro.health.saved'));
    }

    public function setRange(int $days, Entitlements $entitlements): void
    {
        $max = $entitlements->biometricHistoryDays($this->user());
        if ($days > $max) {
            $this->redirectRoute('member.upgrade', ['feature' => 'biometric_analytics'], navigate: true);

            return;
        }
        $this->range = in_array($days, [7, 30, 90], true) ? $days : 7;
    }

    /* ------------------------------ Data ------------------------------ */

    /** @return array{labels: list<string>, water: list<int>, sleep: list<float|null>, sys: list<int|null>, dia: list<int|null>} */
    private function series(int $days): array
    {
        $user = $this->user();
        $from = $this->today()->subDays($days - 1);

        $water = $user->waterIntakes()->whereDate('consumed_on', '>=', $from->toDateString())
            ->selectRaw('consumed_on, SUM(amount_ml) as total')->groupBy('consumed_on')->pluck('total', 'consumed_on')
            ->mapWithKeys(fn ($v, $k) => [substr((string) $k, 0, 10) => (int) $v]);

        $sleep = $user->sleepLogs()->whereDate('slept_on', '>=', $from->toDateString())->get()
            ->mapWithKeys(fn (SleepLog $s) => [$s->slept_on->toDateString() => $s->hours]);

        /** @var Collection<string, Collection<int, BloodPressureReading>> $bp */
        $bp = $user->bloodPressureReadings()->where('measured_at', '>=', $from->startOfDay()->utc())->get()
            ->groupBy(fn (BloodPressureReading $r) => $r->measured_at->toDateString());

        $out = ['labels' => [], 'water' => [], 'sleep' => [], 'sys' => [], 'dia' => []];
        for ($d = $from; $d->lte($this->today()); $d = $d->addDay()) {
            $key = $d->toDateString();
            $out['labels'][] = $d->format($days > 30 ? 'd/m' : 'D d');
            $out['water'][] = (int) ($water[$key] ?? 0);
            $out['sleep'][] = $sleep[$key] ?? null;
            $out['sys'][] = isset($bp[$key]) ? (int) round($bp[$key]->avg('systolic')) : null;
            $out['dia'][] = isset($bp[$key]) ? (int) round($bp[$key]->avg('diastolic')) : null;
        }

        return $out;
    }

    public function render(): View
    {
        $entitlements = app(Entitlements::class);
        $user = $this->user()->loadMissing('profile');
        $maxRange = $entitlements->biometricHistoryDays($user);
        $this->range = min($this->range, $maxRange);

        $series = $this->series($this->range);
        $sleepValues = array_values(array_filter($series['sleep'], fn ($v) => $v !== null));

        return view('livewire.health.tracker', [
            'waterToday' => $this->waterToday(),
            'waterGoal' => WaterIntake::dailyGoalFor($user),
            'hasWeight' => (float) ($user->profile?->weight_kg ?? 0) > 0,
            'latestBp' => $user->bloodPressureReadings()->latest('measured_at')->first(),
            'recentBp' => $user->bloodPressureReadings()->latest('measured_at')->limit(5)->get(),
            'lastSleep' => $user->sleepLogs()->latest('slept_on')->first(),
            'series' => $series,
            'avgSleep' => $sleepValues ? round(array_sum($sleepValues) / count($sleepValues), 1) : null,
            'maxRange' => $maxRange,
            'pro' => $maxRange > 7,
        ])->title(__('pro.health.title'));
    }
}
