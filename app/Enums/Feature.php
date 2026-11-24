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

    // Pro tier
    case CoachChat = 'coach_chat';                       // chat + images with the linked coach
    case VideoCalls = 'video_calls';                     // Jitsi rooms with the linked coach
    case UnlimitedAssistant = 'unlimited_assistant';     // AI chatbot without the daily cap
    case BiometricAnalytics = 'biometric_analytics';     // 30/90-day health trends & charts
    case DetailedReports = 'detailed_reports';           // detailed PDF reports

    /** Features shown on the Upgrade page, in display order. */
    public static function proHighlights(): array
    {
        return [self::CoachChat, self::VideoCalls, self::UnlimitedAssistant, self::BiometricAnalytics, self::DetailedReports, self::UnlimitedRegeneration];
    }
}
