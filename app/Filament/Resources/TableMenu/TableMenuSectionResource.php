<?php

namespace App\Filament\Resources\TableMenu;

use App\Filament\Resources\TableMenu\Pages\ManageTableMenuSections;
use App\Models\TableMenuSection;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Masa menüsü bölümleri: QR menüde bu sırayla, üstte sekme olarak görünür. */
class TableMenuSectionResource extends Resource
{
    protected static ?string $model = TableMenuSection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Masa menüsü (QR)';

    protected static ?string $navigationLabel = 'Bölümler';

    protected static ?string $slug = 'masa-menusu/bolumler';

    protected static ?string $modelLabel = 'Masa menüsü bölümü';

    protected static ?string $pluralModelLabel = 'Masa menüsü bölümleri';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('menu');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Bölüm adı')->placeholder('Kahvaltılar')->required()->maxLength(80)->columnSpanFull(),
            TextInput::make('description')->label('Kısa açıklama')->placeholder('09:00 – 13:00 arası')->maxLength(160)->columnSpanFull(),
            Toggle::make('is_active')->label('Menüde göster')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Bölüm')->description(fn (TableMenuSection $r): ?string => $r->description)->weight('semibold')->searchable(),
                TextColumn::make('items_count')->label('Ürün')->counts('items')->badge()->color('gray'),
                ToggleColumn::make('is_active')->label('Menüde'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Bu bölüm ve içindeki masa menüsü ürünleri silinir. Teslimat menüsü etkilenmez.'),
            ])
            ->emptyStateHeading('Masa menüsünde bölüm yok')
            ->emptyStateDescription('"Kahvaltılar", "Sıcak içecekler" gibi bölümler ekleyin ya da Ürünler ekranından teslimat menünüzü kopyalayın.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageTableMenuSections::route('/')];
    }
}
