<?php

namespace App\Filament\Resources\Staff;

use App\Filament\Resources\Staff\Pages\ManageStaff;
use App\Models\RestaurantStaff;
use App\Services\Staff\StaffAccounts;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/**
 * Personel hesapları ve yetkileri. Kasiyer, mutfak, müdür gibi roller hazır yetkilerle gelir; yetkiler tek tek değiştirilebilir.
 * Restoran sahibi her şeyi görür; personel yalnızca yetkili olduğu ekranları görür.
 */
class StaffResource extends Resource
{
    protected static ?string $model = RestaurantStaff::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Personel';

    protected static ?string $modelLabel = 'Personel';

    protected static ?string $pluralModelLabel = 'Personel';

    protected static ?string $slug = 'personel';

    protected static ?int $navigationSort = 9;

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->hasPermission('staff');
    }

    /** Yalnız bu restoranın personeli; kişi kendi kaydını düzenleyemez (kendi yetkisini artıramaz / kendini kapatamaz). */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('restaurant_id', Auth::user()?->currentRestaurant()?->id ?? 0)
            ->where('user_id', '!=', Auth::id());
    }

    public static function form(Schema $schema): Schema
    {
        $isOwner = (bool) Auth::user()?->isRestaurantOwner();

        return $schema->components([
            Section::make('Kişi ve giriş bilgileri')
                ->description('Personel restoran paneline bu e-posta ve şifreyle girer.')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('Ad')->required()->maxLength(60),
                    TextInput::make('surname')->label('Soyad')->maxLength(60),
                    TextInput::make('email')
                        ->label('E-posta')
                        ->email()
                        ->required()
                        ->maxLength(120)
                        ->unique(table: 'users', column: 'email', ignorable: fn (?RestaurantStaff $record) => $record?->user),
                    TextInput::make('phone')->label('Telefon')->tel()->maxLength(20)->helperText('İsteğe bağlı; müşterilere gösterilmez.'),
                    TextInput::make('password')
                        ->label(fn (string $operation): string => $operation === 'create' ? 'Şifre' : 'Yeni şifre')
                        ->password()
                        ->revealable()
                        ->rule(Password::min(8))
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Değiştirmek istemiyorsanız boş bırakın.' : 'En az 8 karakter.'),
                ]),
            Section::make('Rol ve yetkiler')
                ->schema([
                    Select::make('role')
                        ->label('Rol')
                        ->options(collect(RestaurantStaff::ROLES)->map(fn (array $r) => $r['label'])->all())
                        ->default('cashier')
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state && $state !== 'custom') {
                                $set('permissions', RestaurantStaff::ROLES[$state]['permissions']);
                            }
                        })
                        ->helperText('Rol seçince yetkiler hazır gelir; aşağıdan tek tek değiştirebilirsiniz.'),
                    CheckboxList::make('permissions')
                        ->label('Yetkiler')
                        ->options(RestaurantStaff::PERMISSIONS)
                        ->disableOptionWhen(fn (string $value): bool => $value === 'staff' && ! $isOwner)
                        ->default(RestaurantStaff::ROLES['cashier']['permissions'])
                        ->columns(2)
                        ->helperText($isOwner ? '"Personel yönetimi" verilen kişi başka personel ekleyip çıkarabilir.' : '"Personel yönetimi" yetkisini yalnız restoran sahibi verebilir.'),
                    Toggle::make('is_active')
                        ->label('Aktif')
                        ->helperText('Pasif personel panele giremez; açık oturumu hemen kapanır.')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Personel')
                    ->formatStateUsing(fn (RestaurantStaff $record): string => trim($record->user?->name.' '.$record->user?->surname))
                    ->description(fn (RestaurantStaff $record): string => $record->user?->email ?? '')
                    ->weight('semibold'),
                TextColumn::make('role')
                    ->label('Rol')
                    ->formatStateUsing(fn (RestaurantStaff $record): string => $record->roleLabel())
                    ->badge()
                    ->color('gray'),
                TextColumn::make('permissions')
                    ->label('Yetkiler')
                    ->state(fn (RestaurantStaff $record): string => collect($record->permissions ?? [])
                        ->map(fn (string $p): string => str($p === 'settings' ? 'Ayarlar' : RestaurantStaff::PERMISSIONS[$p] ?? $p)->before(' (')->toString())
                        ->implode(', ') ?: '—')
                    ->wrap(),
                TextColumn::make('last_login_at')->label('Son giriş')->since()->placeholder('Hiç girmedi'),
                TextColumn::make('is_active')
                    ->label('Durum')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Pasif')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalCancelActionLabel('Vazgeç')
                    ->fillForm(fn (RestaurantStaff $record): array => StaffAccounts::formData($record))
                    ->using(fn (RestaurantStaff $record, array $data): RestaurantStaff => StaffAccounts::update($record, $data)),
                DeleteAction::make()
                    ->label('Çıkar')
                    ->modalHeading('Personeli çıkar')
                    ->modalDescription('Bu kişi artık panele giremez. Geçmiş sipariş kayıtları korunur.')
                    ->using(fn (RestaurantStaff $record) => StaffAccounts::delete($record)),
            ])
            ->emptyStateHeading('Henüz personel eklemediniz')
            ->emptyStateDescription('Kasiyer, mutfak, müdür gibi hesaplar açın; herkes yalnızca kendi işiyle ilgili ekranları görür.')
            ->emptyStateIcon(Heroicon::OutlinedUserGroup);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStaff::route('/'),
        ];
    }
}
