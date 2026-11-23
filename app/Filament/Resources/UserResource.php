<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'المستخدمون';

    protected static ?string $navigationGroup = 'إدارة المستخدمين';

    protected static ?string $modelLabel = 'مستخدم';

    protected static ?string $pluralModelLabel = 'المستخدمون';

    private const ROLE_LABELS = ['admin' => 'مدير', 'coach' => 'مدرّب / نادٍ', 'member' => 'عضو'];

    private static function portalRoles(Builder $query): Builder
    {
        return $query->where('guard_name', 'web')->whereIn('name', User::PORTAL_ROLES);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('معلومات أساسية')->schema([
                TextInput::make('name')->label('الاسم')->required()->maxLength(100),
                TextInput::make('email')->label('البريد الإلكتروني')->email()->nullable()
                    ->unique(ignoreRecord: true)->maxLength(255),
                TextInput::make('phone')->label('الهاتف')->tel()->required()->unique(ignoreRecord: true)->maxLength(20),
                TextInput::make('password')->label('كلمة المرور')->password()
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $context): bool => $context === 'create'),
            ])->columns(2),

            Section::make('البوابة والحالة')->schema([
                Select::make('roles')->label('الدور')
                    ->relationship(titleAttribute: 'name', modifyQueryUsing: fn (Builder $query) => self::portalRoles($query))
                    ->getOptionLabelFromRecordUsing(fn ($record) => self::ROLE_LABELS[$record->name] ?? $record->name)
                    ->multiple()->maxItems(1)->preload()->required()
                    ->helperText('دور واحد فقط لكل حساب (عضو / مدرّب / مدير).'),
                Toggle::make('is_active')->label('نشط (تفعيل حسابات المدرّبين من هنا)')->default(true),
                Select::make('locale')->label('اللغة')->options(['ar' => 'العربية', 'en' => 'English'])->default('ar'),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('roles'))
            ->columns([
                TextColumn::make('name')->label('الاسم')->searchable()->sortable(),
                TextColumn::make('email')->label('البريد')->searchable()->toggleable(),
                TextColumn::make('phone')->label('الهاتف')->searchable(),
                TextColumn::make('roles.name')->label('الدور')->badge()
                    ->formatStateUsing(fn (string $state): string => self::ROLE_LABELS[$state] ?? $state),
                IconColumn::make('is_active')->label('نشط')->boolean(),
                TextColumn::make('onboarded_at')->label('أكمل الإعداد')->since()->toggleable(),
                TextColumn::make('created_at')->label('تاريخ الإنشاء')->dateTime('Y-m-d H:i')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')->label('الدور')
                    ->relationship('roles', 'name', fn (Builder $query) => self::portalRoles($query))
                    ->getOptionLabelFromRecordUsing(fn ($record) => self::ROLE_LABELS[$record->name] ?? $record->name),
                Tables\Filters\TernaryFilter::make('is_active')->label('الحالة'),
            ])
            ->actions([
                Tables\Actions\Action::make('activate')->label('تفعيل')->icon('heroicon-o-check-badge')->color('success')
                    ->visible(fn (User $record): bool => ! $record->is_active)
                    ->requiresConfirmation()
                    ->action(fn (User $record) => $record->forceFill(['is_active' => true])->save()),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
