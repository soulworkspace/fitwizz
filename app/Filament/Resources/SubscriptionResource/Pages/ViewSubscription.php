<?php

declare(strict_types=1);

namespace App\Filament\Resources\SubscriptionResource\Pages;

use App\Filament\Resources\SubscriptionResource;
use App\Models\Subscription;
use App\Services\Billing\SubscriptionService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewSubscription extends ViewRecord
{
    protected static string $resource = SubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')->label('تأكيد الدفع وتفعيل')->icon('heroicon-o-check-badge')->color('success')
                ->visible(fn () => $this->record->isPending())
                ->requiresConfirmation()
                ->form([Textarea::make('note')->label('ملاحظة داخلية (اختياري)')->maxLength(500)])
                ->action(function (array $data): void {
                    app(SubscriptionService::class)->activate($this->record, auth()->user(), $data['note'] ?? null);
                    Notification::make()->title('تم تفعيل الاشتراك')->success()->send();
                    $this->redirect(SubscriptionResource::getUrl('view', ['record' => $this->record]));
                }),
            Action::make('reject')->label('رفض')->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn () => $this->record->isPending())
                ->requiresConfirmation()
                ->form([Textarea::make('note')->label('سبب الرفض (يظهر للمستخدم)')->required()->maxLength(500)])
                ->action(function (array $data): void {
                    /** @var Subscription $record */
                    $record = $this->record;
                    app(SubscriptionService::class)->reject($record, auth()->user(), $data['note']);
                    Notification::make()->title('تم رفض الطلب')->warning()->send();
                    $this->redirect(SubscriptionResource::getUrl('view', ['record' => $record]));
                }),
        ];
    }
}
