<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Filament\Resources\SubscriptionResource\Pages;
use App\Models\Subscription;
use App\Services\Billing\SubscriptionService;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\Section as InfoSection;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/** Payments & memberships: confirm CCP / BaridiMob receipts, audit online payments. */
class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'الاشتراكات والمدفوعات';

    protected static ?string $navigationLabel = 'الاشتراكات';

    protected static ?string $modelLabel = 'اشتراك';

    protected static ?string $pluralModelLabel = 'الاشتراكات';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $n = Subscription::query()->where('status', SubscriptionStatus::Pending->value)
            ->whereIn('payment_method', [PaymentMethod::Ccp->value, PaymentMethod::BaridiMob->value])->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user:id,name,email,phone', 'plan']))
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('user.name')->label('المستخدم')->searchable()
                    ->description(fn (Subscription $r) => $r->user?->phone ?: $r->user?->email),
                TextColumn::make('plan.name_ar')->label('الباقة'),
                TextColumn::make('payment_method')->label('طريقة الدفع')->badge()
                    ->formatStateUsing(fn (PaymentMethod $state) => $state->label())
                    ->color(fn (PaymentMethod $state) => $state->isManual() ? 'warning' : 'info'),
                TextColumn::make('amount')->label('المبلغ')
                    ->formatStateUsing(fn ($state, Subscription $r) => number_format((float) $state, $r->currency === 'DZD' ? 0 : 2) . ' ' . $r->currency),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(fn (SubscriptionStatus $state) => $state->label())
                    ->color(fn (SubscriptionStatus $state) => $state->color()),
                TextColumn::make('transfer_ref')->label('رقم العملية')->toggleable(isToggledHiddenByDefault: true)->copyable(),
                TextColumn::make('ends_at')->label('ينتهي')->date('Y-m-d')->sortable()->placeholder('—'),
                TextColumn::make('created_at')->label('أُنشئ')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(SubscriptionStatus::options()),
                SelectFilter::make('payment_method')->label('طريقة الدفع')->options(PaymentMethod::options()),
            ])
            ->actions([
                Action::make('receipt')->label('الوصل')->icon('heroicon-o-photo')->color('gray')
                    ->url(fn (Subscription $r) => $r->receiptUrl(), shouldOpenInNewTab: true)
                    ->visible(fn (Subscription $r) => filled($r->receipt_path)),
                self::approveAction(),
                self::rejectAction(),
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function approveAction(): Action
    {
        return Action::make('approve')->label('تأكيد الدفع وتفعيل')->icon('heroicon-o-check-badge')->color('success')
            ->visible(fn (Subscription $r) => $r->isPending())
            ->requiresConfirmation()
            ->modalHeading('تأكيد استلام الدفع')
            ->modalDescription(fn (Subscription $r) => "سيتم تفعيل «{$r->plan?->name_ar}» للمستخدم {$r->user?->name} لمدة {$r->plan?->duration_days} يوماً.")
            ->form([Textarea::make('note')->label('ملاحظة داخلية (اختياري)')->maxLength(500)])
            ->action(function (Subscription $r, array $data): void {
                app(SubscriptionService::class)->activate($r, auth()->user(), $data['note'] ?? null);
                Notification::make()->title('تم تفعيل الاشتراك')->success()->send();
            });
    }

    public static function rejectAction(): Action
    {
        return Action::make('reject')->label('رفض')->icon('heroicon-o-x-circle')->color('danger')
            ->visible(fn (Subscription $r) => $r->isPending())
            ->requiresConfirmation()
            ->form([Textarea::make('note')->label('سبب الرفض (يظهر للمستخدم)')->required()->maxLength(500)])
            ->action(function (Subscription $r, array $data): void {
                app(SubscriptionService::class)->reject($r, auth()->user(), $data['note']);
                Notification::make()->title('تم رفض الطلب')->warning()->send();
            });
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            InfoSection::make('الطلب')->schema([
                TextEntry::make('user.name')->label('المستخدم'),
                TextEntry::make('user.phone')->label('الهاتف')->placeholder('—'),
                TextEntry::make('user.email')->label('البريد')->placeholder('—'),
                TextEntry::make('plan.name_ar')->label('الباقة'),
                TextEntry::make('payment_method')->label('طريقة الدفع')->formatStateUsing(fn (PaymentMethod $state) => $state->label()),
                TextEntry::make('amount')->label('المبلغ')->formatStateUsing(fn ($state, Subscription $r) => $state . ' ' . $r->currency),
                TextEntry::make('status')->label('الحالة')->badge()->formatStateUsing(fn (SubscriptionStatus $state) => $state->label())
                    ->color(fn (SubscriptionStatus $state) => $state->color()),
                TextEntry::make('payer_name')->label('اسم المُرسِل')->placeholder('—'),
                TextEntry::make('transfer_ref')->label('رقم العملية')->placeholder('—')->copyable(),
                TextEntry::make('provider_ref')->label('مرجع البوابة')->placeholder('—')->copyable(),
                TextEntry::make('starts_at')->label('يبدأ')->dateTime('Y-m-d H:i')->placeholder('—'),
                TextEntry::make('ends_at')->label('ينتهي')->dateTime('Y-m-d H:i')->placeholder('—'),
                TextEntry::make('reviewer.name')->label('راجعه')->placeholder('—'),
                TextEntry::make('admin_note')->label('ملاحظة')->placeholder('—')->columnSpanFull(),
            ])->columns(3),
            InfoSection::make('وصل الدفع')
                ->visible(fn (Subscription $r) => filled($r->receipt_path))
                ->schema([
                    TextEntry::make('receipt_path')->hiddenLabel()->columnSpanFull()
                        ->formatStateUsing(function (Subscription $r): HtmlString {
                            $url = e((string) $r->receiptUrl());
                            if (str_ends_with(strtolower((string) $r->receipt_path), '.pdf')) {
                                return new HtmlString("<iframe src=\"{$url}\" style=\"width:100%;height:600px;border:0;border-radius:12px\"></iframe>");
                            }

                            return new HtmlString("<a href=\"{$url}\" target=\"_blank\"><img src=\"{$url}\" style=\"max-height:600px;border-radius:12px\" alt=\"receipt\"></a>");
                        }),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubscriptions::route('/'),
            'view' => Pages\ViewSubscription::route('/{record}'),
        ];
    }
}
