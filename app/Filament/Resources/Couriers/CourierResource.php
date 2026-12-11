<?php

namespace App\Filament\Resources\Couriers;

use App\Enums\OrderStatus;
use App\Enums\VehicleType;
use App\Filament\Resources\Couriers\Pages\ManageCouriers;
use App\Models\Courier;
use App\Services\Couriers\CourierAccounts;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

/**
 * Restoranın kendi kuryeleri. Kurye hesabını restoran açar; kurye ayrı kurye panelinden (config panels.kurye_url) girer.
 * Hak ediş takibini restoran kurye bazında açıp kapatır (ücretlendirme ileride).
 */
class CourierResource extends Resource
{
    protected static ?string $model = Courier::class;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('couriers');
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $navigationLabel = 'Kuryeler';

    protected static ?string $modelLabel = 'Kurye';

    protected static ?string $pluralModelLabel = 'Kuryeler';

    protected static ?string $slug = 'kuryeler';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kurye bilgileri')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('Ad')->required()->maxLength(60),
                    TextInput::make('surname')->label('Soyad')->required()->maxLength(60),
                    TextInput::make('phone')
                        ->label('Cep telefonu')
                        ->tel()
                        ->placeholder('05XX XXX XX XX')
                        ->required()
                        ->rule('regex:/^\D*0?\D*5(\D*\d){9}\D*$/')
                        ->validationMessages(['regex' => 'Cep telefonunu 05XX XXX XX XX biçiminde yazın.'])
                        ->helperText('Müşteri aramaları önce bu numarayı çalar.'),
                    Select::make('vehicle_type')
                        ->label('Araç')
                        ->options(VehicleType::class)
                        ->default(VehicleType::Motorcycle->value)
                        ->required(),
                ]),
            Section::make('Giriş bilgileri')
                ->description('Kurye bu bilgilerle kurye paneline girer.')
                ->columns(2)
                ->schema([
                    TextInput::make('email')
                        ->label('E-posta')
                        ->email()
                        ->required()
                        ->maxLength(120)
                        ->unique(table: 'users', column: 'email', ignorable: fn (?Courier $record) => $record?->user),
                    TextInput::make('password')
                        ->label(fn (string $operation): string => $operation === 'create' ? 'Şifre' : 'Yeni şifre')
                        ->password()
                        ->revealable()
                        ->rule(Password::min(8))
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Değiştirmek istemiyorsanız boş bırakın.' : 'En az 8 karakter.'),
                ]),
            Section::make('Durum')
                ->columns(2)
                ->schema([
                    Toggle::make('is_active')
                        ->label('Aktif')
                        ->helperText('Pasif kurye panele giremez ve sipariş atanamaz.')
                        ->default(true),
                    Toggle::make('earnings_enabled')
                        ->label('Hak ediş takibi')
                        ->helperText('Açıkken teslim ettiği siparişler hak edişine sayılır. Ücret hesabı yakında.')
                        ->default(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $open = [OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::OnTheWay];

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('user')
                ->withCount([
                    'orders as active_count' => fn (Builder $q) => $q->withoutGlobalScopes()->whereIn('status', $open),
                    'orders as today_count' => fn (Builder $q) => $q->withoutGlobalScopes()->where('status', OrderStatus::Delivered)->whereDate('delivered_at', today()),
                    'orders as earning_count' => fn (Builder $q) => $q->withoutGlobalScopes()->where('courier_earning_counted', true)->whereDate('delivered_at', '>=', now()->startOfMonth()),
                ]))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Kurye')
                    ->formatStateUsing(fn (Courier $record): string => $record->fullName())
                    ->description(fn (Courier $record): string => $record->user?->email ?? '')
                    ->searchable(['name', 'surname', 'email'])
                    ->weight('semibold'),
                TextColumn::make('availability')
                    ->label('Durum')
                    ->state(fn (Courier $record): string => $record->availabilityLabel($record->active_count))
                    ->badge()
                    ->color(fn (Courier $record): string => match (true) {
                        ! $record->is_active => 'gray',
                        $record->active_count > 0 => 'warning',
                        $record->isOnline() => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('vehicle_type')->label('Araç')->badge()->color('gray'),
                TextColumn::make('today_count')->label('Bugün teslim')->alignCenter(),
                TextColumn::make('earning_count')
                    ->label('Bu ay hak ediş')
                    ->state(fn (Courier $record): string => $record->earnings_enabled || $record->earning_count ? $record->earning_count.' teslimat' : '—')
                    ->tooltip('Hak ediş takibi açıkken teslim edilen siparişler. Ücret hesabı yakında.'),
                ToggleColumn::make('earnings_enabled')->label('Hak ediş'),
                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->afterStateUpdated(function (Courier $record, bool $state): void {
                        if (! $state) {
                            $record->forceFill(['status' => 'offline'])->save();
                        }
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalCancelActionLabel('Vazgeç')
                    ->fillForm(fn (Courier $record): array => CourierAccounts::formData($record))
                    ->using(fn (Courier $record, array $data): Courier => CourierAccounts::update($record, $data)),
            ])
            ->emptyStateHeading('Henüz kuryeniz yok')
            ->emptyStateDescription('Kurye ekleyin; siparişleri kuryeye atayabilir, kurye de teslimatı kurye panelinden yönetir.')
            ->emptyStateIcon(Heroicon::OutlinedTruck);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCouriers::route('/'),
        ];
    }
}
