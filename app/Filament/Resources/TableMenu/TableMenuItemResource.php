<?php

namespace App\Filament\Resources\TableMenu;

use App\Filament\Resources\TableMenu\Pages\ManageTableMenuItems;
use App\Models\TableMenuItem;
use App\Models\TableMenuSection;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Masa menüsü ürünleri: isim, açıklama, görsel ve salon fiyatı teslimat menüsünden ayrı girilir.
 * Fiyatlar listeden doğrudan değiştirilebilir.
 */
class TableMenuItemResource extends Resource
{
    protected static ?string $model = TableMenuItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Masa menüsü (QR)';

    protected static ?string $navigationLabel = 'Ürünler ve fiyatlar';

    protected static ?string $slug = 'masa-menusu/urunler';

    protected static ?string $modelLabel = 'Masa menüsü ürünü';

    protected static ?string $pluralModelLabel = 'Masa menüsü';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('menu');
    }

    /** Bölümler, Bölümler ekranındaki sırayla; bölüm içinde ürün sırası (tablo sıralaması bunun ardından gelir). */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('section')
            ->withCount('optionGroups')
            ->orderBy(TableMenuSection::withoutGlobalScopes()->select('sort_order')->whereColumn('table_menu_sections.id', 'table_menu_items.table_menu_section_id')->limit(1))
            ->orderBy('table_menu_section_id');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'md' => 3])->columnSpanFull()->schema([
                Grid::make(2)->columnSpan(['md' => 2])->schema([
                    Select::make('table_menu_section_id')
                        ->label('Bölüm')
                        ->options(fn () => TableMenuSection::query()->orderBy('sort_order')->pluck('name', 'id'))
                        ->required()
                        ->searchable()
                        ->createOptionForm([
                            TextInput::make('name')->label('Bölüm adı')->required()->maxLength(80),
                        ])
                        ->createOptionUsing(fn (array $data): int => TableMenuSection::create([
                            'name' => $data['name'],
                            'sort_order' => (int) TableMenuSection::max('sort_order') + 1,
                        ])->getKey())
                        ->columnSpanFull(),
                    TextInput::make('name')->label('Ürün adı')->required()->maxLength(120)->columnSpanFull(),
                    Textarea::make('description')->label('Açıklama / içindekiler')->rows(2)->maxLength(300)->columnSpanFull(),
                    TextInput::make('price')
                        ->label('Masa fiyatı')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(999999)
                        ->step('0.01')
                        ->suffix('₺')
                        ->helperText('Salon fiyatı; online sipariş fiyatından bağımsız.'),
                    TextInput::make('price_note')
                        ->label('Fiyat notu')
                        ->placeholder('100 gr / Porsiyon / Günlük fiyat')
                        ->maxLength(40)
                        ->helperText('Fiyat boşsa yerine bu yazı görünür.'),
                    CheckboxList::make('badges')
                        ->label('Etiketler')
                        ->options(TableMenuItem::BADGES)
                        ->columns(3)
                        ->columnSpanFull(),
                    Toggle::make('is_active')->label('Menüde göster')->default(true),
                ]),
                FileUpload::make('image')
                    ->label('Görsel')
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatioOptions(['1:1', '4:3'])
                    ->disk('public')
                    ->directory('masa-menu')
                    ->visibility('public')
                    ->maxSize(4096)
                    ->helperText('Kare veya 4:3, en fazla 4 MB.')
                    ->columnSpan(['md' => 1]),
            ]),
            Section::make('Seçenekler')
                ->description('Boyut, ekstra malzeme, sos gibi müşterinin masada seçeceği gruplar. Ek fiyatlar teslimat menüsünden bağımsızdır.')
                ->collapsible()
                ->columnSpanFull()
                ->schema([
                    Repeater::make('optionGroups')
                        ->hiddenLabel()
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->defaultItems(0)
                        ->collapsible()
                        ->collapsed(fn (string $operation): bool => $operation === 'edit')
                        ->cloneable()
                        ->addActionLabel('Seçenek grubu ekle')
                        ->itemLabel(fn (array $state): string => self::groupLabel($state))
                        ->columns(4)
                        ->schema([
                            TextInput::make('name')->label('Grup adı')->placeholder('Boyut / Ekstra malzeme')->required()->maxLength(80)->live(onBlur: true)->columnSpan(2),
                            TextInput::make('description')->label('Müşteriye not')->placeholder('En fazla 3 seçilebilir')->maxLength(120)->columnSpan(2),
                            Toggle::make('is_required')
                                ->label('Seçim zorunlu')
                                ->inline(false)
                                ->live()
                                ->afterStateUpdated(function (bool $state, Set $set, Get $get): void {
                                    if ($state && (int) $get('min_select') < 1) {
                                        $set('min_select', 1);
                                    }
                                }),
                            TextInput::make('min_select')->label('En az')->integer()->minValue(fn (Get $get): int => $get('is_required') ? 1 : 0)->maxValue(20)->default(0)->required(),
                            TextInput::make('max_select')->label('En fazla')->integer()->minValue(1)->maxValue(20)->gte('min_select')
                                ->validationMessages(['gte' => '"En fazla", "En az" değerinden küçük olamaz.'])->default(1)->required(),
                            Repeater::make('options')
                                ->label('Seçenekler')
                                ->relationship()
                                ->orderColumn('sort_order')
                                ->defaultItems(1)
                                ->minItems(1)
                                ->addActionLabel('Seçenek ekle')
                                ->table([
                                    Repeater\TableColumn::make('Seçenek'),
                                    Repeater\TableColumn::make('Ek fiyat')->width('150px'),
                                    Repeater\TableColumn::make('Var')->width('80px')->alignment('center'),
                                ])
                                ->schema([
                                    TextInput::make('name')->placeholder('Ekstra peynir')->required()->maxLength(80),
                                    TextInput::make('extra_price')->prefix('+₺')->numeric()->minValue(0)->maxValue(99999)->step(0.01)->default(0)->required(),
                                    Toggle::make('is_available')->default(true),
                                ])
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    private static function groupLabel(array $state): string
    {
        if (blank($state['name'] ?? null)) {
            return 'Yeni seçenek grubu';
        }

        return implode(' · ', array_filter([
            $state['name'],
            ! empty($state['is_required']) ? 'zorunlu' : 'isteğe bağlı',
            filled($state['max_select'] ?? null) ? 'en fazla '.(int) $state['max_select'] : null,
        ]));
    }

    public static function table(Table $table): Table
    {
        return $table
            
            ->defaultGroup(Group::make('table_menu_section_id')
                ->label('Bölüm')
                ->titlePrefixedWithLabel(false)
                ->getTitleFromRecordUsing(fn (TableMenuItem $r): string => $r->section?->name ?? '—'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated([25, 50, 100, 'all'])
            ->defaultPaginationPageOption(50)
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->square()->imageSize(44),
                TextColumn::make('name')
                    ->label('Ürün')
                    ->description(fn (TableMenuItem $r): ?string => trim(($r->option_groups_count ? '⚙ '.$r->option_groups_count.' seçenek grubu · ' : '').($r->description ? str($r->description)->limit(60) : ''), ' ·') ?: null)
                    ->weight('semibold')
                    ->searchable(),
                TextInputColumn::make('price')
                    ->label('Masa fiyatı (₺)')
                    // Düz metin + sayısal klavye: sayı kutusunun oklarına yanlışlıkla basıp fiyat değiştirilmesin.
                    ->rules(['nullable', 'regex:/^\d{1,6}([.,]\d{1,2})?$/'])
                    ->updateStateUsing(function (TableMenuItem $record, $state) {
                        $state = is_string($state) ? str_replace(',', '.', trim($state)) : $state;
                        $record->update(['price' => $state === '' || $state === null ? null : $state]);

                        return $record->price;
                    })
                    ->extraInputAttributes(['inputmode' => 'decimal', 'style' => 'max-width:110px;text-align:right'])
                    ->tooltip('Yazıp Enter\'a basın; hemen kaydedilir.'),
                TextColumn::make('price_note')->label('Fiyat notu')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_active')->label('Menüde'),
            ])
            ->filters([
                SelectFilter::make('section')
                    ->label('Bölüm')
                    ->relationship('section', 'name'),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('5xl'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->emptyStateHeading('Masa menünüz boş')
            ->emptyStateDescription('Ürünleri tek tek ekleyin ya da "Teslimat menüsünden kopyala" ile başlayıp salon fiyatlarını düzenleyin.')
            ->emptyStateIcon(Heroicon::OutlinedBookOpen);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTableMenuItems::route('/')];
    }
}
