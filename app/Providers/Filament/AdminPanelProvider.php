<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Pages\AiCoachSettings;
use App\Filament\Resources\AiVoiceLogResource;
use App\Filament\Resources\BodyScanResource;
use App\Filament\Resources\CoachReviewResource;
use App\Filament\Resources\ExerciseResource;
use App\Filament\Resources\MealLogResource;
use App\Filament\Resources\SafetyScreeningResource;
use App\Filament\Resources\SettingResource;
use App\Filament\Resources\SubscriptionPlanResource;
use App\Filament\Resources\SubscriptionResource;
use App\Filament\Resources\UserResource;
use App\Filament\Widgets\FitwizzStats;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('web')
            ->login()
            ->brandName('FITWIZZ Admin')
            ->favicon(asset('favicon.ico'))
            ->colors(['primary' => Color::Emerald])
            // Explicit list: legacy marketplace resources (if still on disk) are never registered.
            ->resources([
                UserResource::class,
                SafetyScreeningResource::class,
                ExerciseResource::class,
                CoachReviewResource::class,
                SubscriptionResource::class,
                SubscriptionPlanResource::class,
                AiVoiceLogResource::class,
                MealLogResource::class,
                BodyScanResource::class,
                SettingResource::class,
            ])
            ->pages([Pages\Dashboard::class, AiCoachSettings::class])
            ->widgets([
                Widgets\AccountWidget::class,
                FitwizzStats::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
