<?php

namespace App\Filament\Resources\MenuTitles;

use App\Filament\Resources\MenuTitles\Pages\ManageMenuTitles;
use App\Models\MenuTitle;
use BackedEnum;
use App\Filament\Resources\MenuTitleItems\MenuDeleteActions;
use Filament\Actions\EditAction;
use App\Support\MenuSchedule;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Menü bölümleri (Pizzalar, Kebaplar, İçecekler...). Müşteri menüsünde bu sırayla görünür.
 */
class MenuTitleResource extends Resource
{
    protected static ?string $model = MenuTitle::class;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('menu');
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Menü';

    protected static ?string $recordTitleAttribute = 'title_name';

    protected static ?string $slug = 'menu-bolumleri';

    protected static ?string $modelLabel = 'Menü bölümü';

    protected static ?string $pluralModelLabel = 'Menü Bölümleri';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title_name')
                ->label('Bölüm Adı')
                ->placeholder('Pizzalar')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Textarea::make('description')
                ->label('Kısa Açıklama')
                ->placeholder('Taş fırında, ince hamur')
                ->rows(2)
                ->maxLength(255)
                ->columnSpanFull(),
            Toggle::make('is_available')
                ->label('Menüde göster')
                ->helperText('Kapalıysa bu bölüm ve içindeki ürünler müşteriye görünmez.')
                ->default(true),
            Section::make('Saat bazlı menü')
                ->description('Kahvaltı, öğle menüsü gibi bölümler yalnızca bu saatlerde sipariş alır; dışında menüde soluk görünür.')
                ->columnSpanFull()
                ->collapsible()
                ->schema([
                    ToggleButtons::make('schedule_preset')
                        ->label('Hazır seçim')
                        ->inline()
                        ->dehydrated(false)
                        ->live()
                        ->columnSpanFull()
                        ->options(['always' => 'Her zaman', 'breakfast' => 'Kahvaltı', 'lunch' => 'Öğle', 'dinner' => 'Akşam', 'night' => 'Gece'])
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            [$from, $until] = match ($state) {
                                'breakfast' => ['08:00', '11:30'],
                                'lunch' => ['11:30', '15:00'],
                                'dinner' => ['17:00', '23:00'],
                                'night' => ['22:00', '03:00'],
                                default => [null, null],
                            };
                            $set('available_from', $from);
                            $set('available_until', $until);
                            if ($state === 'always') {
                                $set('available_days', []);
                            }
                        }),
                    TimePicker::make('available_from')->label('Başlangıç')->seconds(false)
                        ->requiredWith('available_until'),
                    TimePicker::make('available_until')->label('Bitiş')->seconds(false)
                        ->requiredWith('available_from')
                        ->different('available_from')
                        ->helperText('Bitiş başlangıçtan önceyse gece yarısını geçer (22:00 – 03:00).'),
                    CheckboxList::make('available_days')
                        ->label('Günler')
                        ->helperText('Hiçbiri seçilmezse her gün.')
                        ->options([1 => 'Pzt', 2 => 'Sal', 3 => 'Çar', 4 => 'Per', 5 => 'Cum', 6 => 'Cmt', 7 => 'Paz'])
                        ->columns(7)
                        ->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('title_name')
                    ->label('Bölüm')
                    ->description(fn (MenuTitle $record): ?string => filled($record->description) && $record->description !== '0' ? $record->description : null)
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('items_count')
                    ->label('Ürün')
                    ->counts('items')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('available_from')
                    ->label('Servis saati')
                    ->state(fn (MenuTitle $record): string => MenuSchedule::label($record) ?? 'Her zaman')
                    ->badge()
                    ->color(fn (MenuTitle $record): string => MenuSchedule::isScheduled($record) ? (MenuSchedule::isAvailable($record) ? 'success' : 'warning') : 'gray'),
                ToggleColumn::make('is_available')
                    ->label('Menüde'),
            ])
            ->recordActions([
                EditAction::make(),
                MenuDeleteActions::section(),
            ])
            ->emptyStateHeading('Henüz menü bölümü yok')
            ->emptyStateDescription('Önce "Pizzalar", "İçecekler" gibi bölümler oluşturun, sonra ürünleri bu bölümlere ekleyin.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMenuTitles::route('/'),
        ];
    }
}
