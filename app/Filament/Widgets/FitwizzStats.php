<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\PlanStatus;
use App\Models\SafetyScreening;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FitwizzStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('الأعضاء', User::query()->byRole(User::ROLE_MEMBER)->count()),
            Stat::make('مدرّبون بانتظار التفعيل', User::query()->byRole(User::ROLE_COACH)->where('is_active', false)->count())
                ->color('warning'),
            Stat::make('إحالات طبية بانتظار المراجعة', SafetyScreening::query()
                ->where('referral_required', true)->whereNull('clinician_cleared_at')->count())
                ->color('danger'),
            Stat::make('خطط نشطة', WorkoutPlan::query()->where('status', PlanStatus::Active->value)->count()),
            Stat::make('تمارين مسجّلة (7 أيام)', WorkoutLog::query()->where('performed_on', '>=', now()->subDays(7)->toDateString())->count()),
        ];
    }
}
