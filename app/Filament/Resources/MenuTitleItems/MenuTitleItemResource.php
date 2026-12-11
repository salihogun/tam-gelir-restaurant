<?php

namespace App\Filament\Resources\MenuTitleItems;

use App\Filament\Resources\MenuTitleItems\Pages\CreateMenuTitleItem;
use App\Filament\Resources\MenuTitleItems\Pages\EditMenuTitleItem;
use App\Filament\Resources\MenuTitleItems\Pages\ListMenuTitleItems;
use App\Filament\Resources\MenuTitleItems\Schemas\MenuTitleItemForm;
use App\Filament\Resources\MenuTitleItems\Tables\MenuTitleItemsTable;
use App\Models\MenuTitleItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MenuTitleItemResource extends Resource
{
    protected static ?string $model = MenuTitleItem::class;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('menu');
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Menü';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Ürün';

    protected static ?string $pluralModelLabel = 'Ürünler';

    protected static ?string $slug = 'urunler';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return MenuTitleItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MenuTitleItemsTable::configure($table);
    }

    public static function getNavigationBadge(): ?string
    {
        $soldOut = MenuTitleItem::where('is_available', false)->count();

        return $soldOut ? (string) $soldOut : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Tükendi olarak işaretli ürün';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenuTitleItems::route('/'),
            'create' => CreateMenuTitleItem::route('/olustur'),
            'edit' => EditMenuTitleItem::route('/{record}/duzenle'),
        ];
    }
}
