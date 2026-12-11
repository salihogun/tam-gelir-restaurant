<?php

namespace App\Filament\Resources\MenuTitleItems\Schemas;

use App\Models\MenuTitle;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class MenuTitleItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        self::infoSection(),
                        self::priceSection(),
                        self::optionsSection(),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        self::imageSection(),
                        self::statusSection(),
                    ]),
            ]);
    }

    private static function infoSection(): Section
    {
        return Section::make('Ürün Bilgileri')
            ->columns(2)
            ->schema([
                TextInput::make('name')
                    ->label('Ürün Adı')
                    ->placeholder('Margherita Pizza')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('menu_title_id')
                    ->label('Menü Bölümü')
                    ->relationship('menuTitle', 'title_name', fn ($query) => $query->orderBy('sort_order'))
                    ->rule(fn () => Rule::exists('menu_titles', 'id')->where('restaurant_id', MenuTitle::currentRestaurantId()))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('title_name')
                            ->label('Bölüm Adı')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->createOptionModalHeading('Yeni menü bölümü'),
                Select::make('category_id')
                    ->label('Kategori')
                    ->helperText('Müşteri sitesindeki genel filtrelerde kullanılır.')
                    ->relationship('category', 'name', fn ($query) => $query->where('is_active', true)->orderBy('sort_order'))
                    ->preload()
                    ->required(),
                Textarea::make('description')
                    ->label('Açıklama')
                    ->placeholder('Domates sos, mozzarella, taze fesleğen')
                    ->helperText('İçindekiler, gramaj, porsiyon gibi bilgiler.')
                    ->rows(3)
                    ->maxLength(1000)
                    ->columnSpanFull(),
            ]);
    }

    private static function priceSection(): Section
    {
        return Section::make('Fiyat')
            ->columns(3)
            ->schema([
                TextInput::make('price')
                    ->label('Fiyat')
                    ->prefix('₺')
                    ->numeric()
                    ->inputMode('decimal')
                    ->minValue(0)
                    ->step(0.01)
                    ->required()
                    ->live(onBlur: true),
                TextInput::make('discount_price')
                    ->label('İndirimli Fiyat')
                    ->helperText('Boş bırakılırsa indirim yok.')
                    ->prefix('₺')
                    ->numeric()
                    ->inputMode('decimal')
                    ->minValue(0)
                    ->step(0.01)
                    ->lt('price')
                    ->validationMessages(['lt' => 'İndirimli fiyat, normal fiyattan düşük olmalı.']),
                TextInput::make('tax_rate')
                    ->label('KDV Oranı')
                    ->suffix('%')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->default(10),
            ]);
    }

    private static function optionsSection(): Section
    {
        return Section::make('Seçenekler')
            ->description('Boyut, ekstra malzeme, sos gibi müşterinin seçebileceği gruplar. Her grubun içine seçenekleri ve fiyat farklarını ekleyin.')
            ->collapsible()
            ->schema([
                Repeater::make('optionTitles')
                    ->hiddenLabel()
                    ->relationship()
                    ->defaultItems(0)
                    ->collapsible()
                    ->collapsed(fn (string $operation): bool => $operation === 'edit')
                    ->cloneable()
                    ->addActionLabel('Seçenek grubu ekle')
                    ->itemLabel(fn (array $state): ?string => self::optionGroupLabel($state))
                    ->columns(4)
                    ->schema([
                        TextInput::make('name')
                            ->label('Grup Adı')
                            ->placeholder('Ekstra Malzemeler')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->columnSpan(2),
                        TextInput::make('description')
                            ->label('Müşteriye not')
                            ->placeholder('En fazla 3 seçilebilir')
                            ->maxLength(255)
                            ->columnSpan(2),
                        Toggle::make('is_required')
                            ->label('Seçim zorunlu')
                            ->inline(false)
                            ->live()
                            ->afterStateUpdated(function (bool $state, Set $set, Get $get): void {
                                if ($state && (int) $get('min_selectable') < 1) {
                                    $set('min_selectable', 1);
                                }
                            }),
                        TextInput::make('min_selectable')
                            ->label('En az')
                            ->integer()
                            ->minValue(fn (Get $get): int => $get('is_required') ? 1 : 0)
                            ->default(0)
                            ->required(),
                        TextInput::make('max_selectable')
                            ->label('En fazla')
                            ->integer()
                            ->minValue(1)
                            ->gte('min_selectable')
                            ->validationMessages(['gte' => '"En fazla", "En az" değerinden küçük olamaz.'])
                            ->default(1)
                            ->required(),
                        Repeater::make('items')
                            ->label('Seçenekler')
                            ->relationship()
                            ->defaultItems(1)
                            ->minItems(1)
                            ->addActionLabel('Seçenek ekle')
                            ->reorderable(false)
                            ->table([
                                Repeater\TableColumn::make('Seçenek'),
                                Repeater\TableColumn::make('Fiyat farkı')->width('160px'),
                                Repeater\TableColumn::make('Stokta')->width('90px')->alignment('center'),
                            ])
                            ->schema([
                                TextInput::make('name')
                                    ->placeholder('Ekstra Peynir')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('additional_price')
                                    ->prefix('+₺')
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->default(0)
                                    ->required(),
                                Toggle::make('is_available')
                                    ->default(true),
                            ])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function imageSection(): Section
    {
        return Section::make('Görsel')
            ->schema([
                FileUpload::make('image')
                    ->hiddenLabel()
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatioOptions(['1:1', '4:3', '16:9'])
                    ->disk('public')
                    ->directory('menu')
                    ->visibility('public')
                    ->maxSize(4096)
                    ->helperText('Kare veya 4:3, en fazla 4 MB. Müşteri sitesinde ürün kartında görünür.'),
            ]);
    }

    private static function statusSection(): Section
    {
        return Section::make('Durum')
            ->schema([
                Toggle::make('is_active')
                    ->label('Menüde göster')
                    ->helperText('Kapalıysa ürün müşteriye hiç görünmez.')
                    ->default(true),
                Toggle::make('is_available')
                    ->label('Stokta var')
                    ->helperText('Kapatınca ürün "Tükendi" olarak görünür, sipariş alınmaz.')
                    ->default(true),
                Toggle::make('is_popular')
                    ->label('Popüler etiketi')
                    ->helperText('"En çok tercih edilen" rozeti gösterilir.'),
            ]);
    }

    private static function optionGroupLabel(array $state): ?string
    {
        $name = $state['name'] ?? null;
        if (blank($name)) {
            return 'Yeni seçenek grubu';
        }

        $parts = [$name];
        $parts[] = ! empty($state['is_required']) ? 'zorunlu' : 'isteğe bağlı';
        if (filled($state['max_selectable'] ?? null)) {
            $parts[] = 'en fazla '.(int) $state['max_selectable'];
        }

        return implode(' · ', $parts);
    }
}
