<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportDownloadController extends Controller
{
    public function __invoke(Report $report): StreamedResponse
    {
        Gate::authorize('view', $report);

        $disk = Storage::disk($report->disk);
        abort_unless($disk->exists($report->path), 404);

        return $disk->download($report->path, basename($report->path), ['Content-Type' => 'application/pdf']);
    }
}
