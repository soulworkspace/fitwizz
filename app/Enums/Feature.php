<?php

declare(strict_types=1);

namespace App\Enums;

enum Feature: string
{
    case PdfExport = 'pdf_export';
    case AdvancedSplits = 'advanced_splits';
    case UnlimitedRegeneration = 'unlimited_regeneration';
    case ProgressAnalytics = 'progress_analytics';
    case CoachDashboard = 'coach_dashboard';
}
