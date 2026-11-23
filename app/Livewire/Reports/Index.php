<?php

declare(strict_types=1);

namespace App\Livewire\Reports;

use App\Enums\Feature;
use App\Exceptions\EntitlementException;
use App\Livewire\Concerns\InteractsWithUser;
use App\Services\Billing\Entitlements;
use App\Services\Report\ReportGenerator;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
final class Index extends Component
{
    use InteractsWithUser;

    public string $locale = '';

    public function mount(): void
    {
        $this->locale = app()->getLocale();
    }

    public function generate(ReportGenerator $generator, Entitlements $entitlements): void
    {
        $user = $this->user();

        try {
            $entitlements->assert($user, Feature::PdfExport);
            $generator->generate($user, in_array($this->locale, ['ar', 'en'], true) ? $this->locale : null);
            $this->toast(__('app.reports.generated'));
        } catch (EntitlementException $e) {
            $this->toast(__($e->translationKey()), 'error');
        } catch (DomainException $e) {
            $this->toast(__($e->getMessage()), 'error');
        } catch (Throwable $e) {
            report($e);
            $this->toast(__('app.errors.generic'), 'error');
        }
    }

    public function delete(int $id): void
    {
        $report = $this->user()->reports()->find($id);
        if ($report === null) {
            return;
        }

        Storage::disk($report->disk)->delete($report->path);
        $report->delete();
        $this->toast(__('app.reports.deleted'));
    }

    public function render(): View
    {
        return view('livewire.reports.index', [
            'reports' => $this->user()->reports()->latest('generated_at')->limit(30)->get(),
        ])->title(__('app.nav.reports'));
    }
}
