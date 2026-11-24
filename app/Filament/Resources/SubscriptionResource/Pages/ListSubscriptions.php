<?php

declare(strict_types=1);

namespace App\Filament\Resources\SubscriptionResource\Pages;

use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Filament\Resources\SubscriptionResource;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListSubscriptions extends ListRecords
{
    protected static string $resource = SubscriptionResource::class;

    public function getTabs(): array
    {
        $manual = [PaymentMethod::Ccp->value, PaymentMethod::BaridiMob->value];

        return [
            'to_review' => Tab::make('بانتظار التأكيد')->icon('heroicon-o-clock')
                ->badge(SubscriptionResource::getNavigationBadge())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SubscriptionStatus::Pending->value)->whereIn('payment_method', $manual)),
            'active' => Tab::make('نشطة')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SubscriptionStatus::Active->value)),
            'all' => Tab::make('الكل'),
        ];
    }
}
