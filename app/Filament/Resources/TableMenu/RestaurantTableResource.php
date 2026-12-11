<?php

namespace App\Filament\Resources\TableMenu;

use App\Filament\Resources\TableMenu\Pages\ManageRestaurantTables;
use App\Models\RestaurantTable;
use App\Services\Restaurants\RestaurantQr;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Masalar: her masanın kendi QR'ı vardır. Müşteri hangi masanın QR'ını okutursa sipariş o masaya düşer.
 * QR'daki kod tahmin edilemez; masa adı URL'de görünmez.
 */
class RestaurantTableResource extends Resource
{
    protected static ?string $model = RestaurantTable::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Masa menüsü (QR)';

    protected static ?string $navigationLabel = 'Masalar ve QR';

    protected static ?string $slug = 'masa-menusu/masalar';

    protected static ?string $modelLabel = 'Masa';

    protected static ?string $pluralModelLabel = 'Masalar';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->hasPermission('menu');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Masa adı')->placeholder('Masa 5 / Bahçe 2')->required()->maxLength(40),
            Toggle::make('is_active')->label('Aktif')->helperText('Pasif masanın QR kodundan sipariş verilemez.')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated([50, 100, 'all'])
            ->columns([
                TextColumn::make('name')->label('Masa')->weight('semibold')->searchable(),
                TextColumn::make('open_orders')
                    ->label('Açık sipariş')
                    ->state(fn (RestaurantTable $r): int => \App\Models\TableOrder::query()->where('restaurant_table_id', $r->id)->whereIn('status', \App\Models\TableOrder::OPEN)->count())
                    ->badge()
                    ->color(fn (int $state): string => $state ? 'warning' : 'gray'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([
                Action::make('card')
                    ->label('QR kart')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (RestaurantTable $r): string => route('filament.restoran.restaurant.table-card', ['masa' => $r->code]), shouldOpenInNewTab: true),
                Action::make('open')
                    ->label('Aç')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (RestaurantTable $r): string => RestaurantQr::url(Auth::user()->currentRestaurant(), 'table', $r->code), shouldOpenInNewTab: true),
                EditAction::make(),
                Action::make('newCode')
                    ->label('QR yenile')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('Bu masanın eski QR kodu çalışmaz olur; yeni kartı yazdırıp masaya koymanız gerekir. Kart çalındıysa ya da kopyalandıysa kullanın.')
                    ->action(fn (RestaurantTable $r) => $r->forceFill(['code' => RestaurantTable::newCode()])->save()),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('cards')
                        ->label('Seçilenlerin kartlarını yazdır')
                        ->icon(Heroicon::OutlinedPrinter)
                        ->action(fn (Collection $records, $livewire) => $livewire->js('window.open('.json_encode(route('filament.restoran.restaurant.table-card', ['masa' => $records->pluck('code')->implode(',')])).', "_blank")'))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Henüz masa eklemediniz')
            ->emptyStateDescription('"Toplu masa ekle" ile Masa 1–20 gibi masaları tek seferde oluşturun; her masaya özel QR kart yazdırın.')
            ->emptyStateIcon(Heroicon::OutlinedSquares2x2);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRestaurantTables::route('/')];
    }
}
