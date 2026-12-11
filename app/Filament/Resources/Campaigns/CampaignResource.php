<?php

namespace App\Filament\Resources\Campaigns;

use App\Filament\Resources\Campaigns\Pages\ManageCampaigns;
use App\Models\Campaign;
use App\Models\MenuTitleItem;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;
use UnitEnum;

/**
 * Kampanyalar: restoran açmadıkça hiçbir kampanya müşteriye uygulanmaz (varsayılan pasif).
 */
class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Kampanyalar';

    protected static ?string $slug = 'kampanyalar';

    protected static ?string $modelLabel = 'Kampanya';

    protected static ?string $pluralModelLabel = 'Kampanyalar';

    protected static ?int $navigationSort = 1;

    /** Aynı anda yalnızca bir tane olabilecek türler. */
    public const SINGLETONS = ['loyalty', 'referral', 'birthday', 'first_order'];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('campaigns');
    }

    public static function form(Schema $schema): Schema
    {
        $is = fn (array $types) => fn (Get $get): bool => in_array($get('type'), $types, true);
        $amountTypes = ['first_order', 'min_amount', 'product_discount', 'happy_hour', 'coupon', 'referral', 'birthday'];

        return $schema->components([
            Grid::make(2)->columnSpanFull()->schema([
                Select::make('type')->label('Kampanya türü')->options(Campaign::TYPES)->required()->live()->native(false)
                    ->disabledOn('edit')
                    ->rules([fn (?Campaign $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                        if (in_array($value, self::SINGLETONS, true) && Campaign::query()->where('type', $value)
                            ->when($record, fn ($q) => $q->whereKeyNot($record->id))->exists()) {
                            $fail('Bu türden zaten bir kampanyanız var; onu düzenleyin.');
                        }
                    }])
                    ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                        if (! $get('name') && $state) {
                            $set('name', Campaign::TYPES[$state]);
                        }
                    }),
                TextInput::make('name')->label('Müşteriye görünen ad')->required()->maxLength(80),
            ]),
            Toggle::make('is_active')->label('Aktif')->default(false)->columnSpanFull()
                ->helperText('Siz açana kadar kampanya müşteriye görünmez ve uygulanmaz.'),

            Section::make('İndirim')->columnSpanFull()->columns(2)
                ->visible(fn (Get $get) => filled($get('type')))
                ->schema([
                    TextInput::make('code')->label('Kupon kodu')->maxLength(30)
                        ->helperText('Harf ve rakam. Müşteri sepette yazar. Ör. HOSGELDIN')
                        ->visible($is(['coupon']))->required($is(['coupon']))
                        ->rules(fn (?Campaign $record) => [Rule::unique('campaigns', 'code')
                            ->where('restaurant_id', Campaign::currentRestaurantId())->ignore($record?->id)])
                        ->dehydrateStateUsing(fn (?string $state) => $state ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $state)) : null),
                    ToggleButtons::make('discount_kind')->label('İndirim şekli')->inline()->default('percent')->live()
                        ->options(['percent' => 'Yüzde (%)', 'fixed' => 'Tutar (₺)'])
                        ->visible($is($amountTypes)),
                    TextInput::make('discount_value')->label(fn (Get $get) => $get('type') === 'referral' ? 'Arkadaşa indirim' : 'İndirim')
                        ->numeric()->minValue(0.01)
                        ->maxValue(fn (Get $get) => $get('discount_kind') === 'percent' ? 100 : 100000)
                        ->suffix(fn (Get $get) => $get('discount_kind') === 'fixed' ? '₺' : '%')
                        ->visible($is($amountTypes))->required($is($amountTypes)),
                    TextInput::make('max_discount')->label('En fazla indirim')->numeric()->minValue(1)->suffix('₺')
                        ->helperText('Yüzdelik indirimde üst sınır (isteğe bağlı).')
                        ->visible(fn (Get $get) => $get('discount_kind') === 'percent' && in_array($get('type'), ['first_order', 'min_amount', 'happy_hour', 'coupon', 'referral', 'birthday'], true)),
                    TextInput::make('min_subtotal')->label(fn (Get $get) => $get('type') === 'min_amount' ? 'Sepet tutarı en az' : 'En az sepet tutarı')
                        ->numeric()->minValue(0)->suffix('₺')
                        ->visible($is(['first_order', 'min_amount', 'happy_hour', 'coupon', 'referral', 'birthday', 'free_delivery']))
                        ->required($is(['min_amount'])),
                    Select::make('product_ids')->label('Geçerli ürünler')->multiple()->searchable()->preload()
                        ->options(fn () => MenuTitleItem::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->helperText(fn (Get $get) => $get('type') === 'happy_hour' ? 'Boş bırakırsanız tüm sepete uygulanır.' : null)
                        ->visible($is(['bogo', 'product_discount', 'happy_hour']))->required($is(['bogo', 'product_discount']))
                        ->columnSpanFull(),
                    TextInput::make('buy_qty')->label('Alınan adet')->integer()->minValue(1)->maxValue(10)->default(1)
                        ->visible($is(['bogo']))->required($is(['bogo'])),
                    TextInput::make('get_qty')->label('Bedava adet')->integer()->minValue(1)->maxValue(10)->default(1)
                        ->helperText('Ör. 2 alana 1 bedava: alınan 2, bedava 1. En ucuz değil, aynı üründen verilir.')
                        ->visible($is(['bogo']))->required($is(['bogo'])),
                    TextInput::make('settings.spend_per_point')->label('Kaç ₺ harcamaya 1 puan')->numeric()->minValue(1)->default(10)->suffix('₺')
                        ->visible($is(['loyalty']))->required($is(['loyalty'])),
                    TextInput::make('settings.redeem_points')->label('Kullanım için puan')->integer()->minValue(1)->default(50)->suffix('puan')
                        ->visible($is(['loyalty']))->required($is(['loyalty'])),
                    TextInput::make('settings.redeem_value')->label('Bu puanın değeri')->numeric()->minValue(1)->default(25)->suffix('₺')
                        ->helperText('Ör. 10 ₺ = 1 puan, 50 puan = 25 ₺ → yaklaşık %5 geri kazanım. Puan, sipariş teslim edilince hesaba geçer.')
                        ->visible($is(['loyalty']))->required($is(['loyalty'])),
                    TextInput::make('settings.reward_value')->label('Davet edene ödül')->numeric()->minValue(1)->default(50)->suffix('₺')
                        ->helperText('Arkadaşının ilk siparişi teslim edilince bir sonraki siparişinde düşülür (90 gün geçerli).')
                        ->visible($is(['referral']))->required($is(['referral'])),
                    TextInput::make('settings.reward_min_subtotal')->label('Ödül için en az sepet')->numeric()->minValue(0)->suffix('₺')
                        ->visible($is(['referral'])),
                    TextInput::make('settings.window_days')->label('Doğum gününden önce/sonra kaç gün geçerli')->integer()->minValue(0)->maxValue(15)->default(3)
                        ->helperText('Yılda bir kez kullanılır. Müşteri doğum tarihini sepette bir kez girer.')
                        ->visible($is(['birthday']))->required($is(['birthday'])),
                    Toggle::make('settings.first_order_only')->label('Yalnızca ilk siparişte geçerli')
                        ->visible($is(['coupon'])),
                ]),

            Section::make('Geçerlilik')->columnSpanFull()->columns(2)->collapsible()
                ->visible(fn (Get $get) => filled($get('type')))
                ->description('Hepsi isteğe bağlı (saat bazlı indirimde saat zorunlu).')
                ->schema([
                    DateTimePicker::make('starts_at')->label('Başlangıç')->seconds(false)->native(false)->displayFormat('d.m.Y H:i'),
                    DateTimePicker::make('ends_at')->label('Bitiş')->seconds(false)->native(false)->displayFormat('d.m.Y H:i')->after('starts_at'),
                    TimePicker::make('hours_from')->label('Saat başlangıcı')->seconds(false)
                        ->required($is(['happy_hour']))->requiredWith('hours_until'),
                    TimePicker::make('hours_until')->label('Saat bitişi')->seconds(false)
                        ->required($is(['happy_hour']))->requiredWith('hours_from')->different('hours_from'),
                    CheckboxList::make('days')->label('Günler (boş: her gün)')->columns(7)->columnSpanFull()
                        ->options([1 => 'Pzt', 2 => 'Sal', 3 => 'Çar', 4 => 'Per', 5 => 'Cum', 6 => 'Cmt', 7 => 'Paz']),
                    TextInput::make('per_customer_limit')->label('Müşteri başına kullanım')->integer()->minValue(1)
                        ->placeholder('Sınırsız')->visible(fn (Get $get) => ! in_array($get('type'), ['loyalty', 'referral', 'birthday', 'first_order'], true)),
                    TextInput::make('total_limit')->label('Toplam kullanım sınırı')->integer()->minValue(1)->placeholder('Sınırsız')
                        ->visible(fn (Get $get) => $get('type') !== 'loyalty'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Kampanya')->weight('semibold')->searchable()
                    ->description(fn (Campaign $r) => $r->typeLabel().($r->code ? ' · '.$r->code : '')),
                TextColumn::make('discount_value')->label('Avantaj')
                    ->state(fn (Campaign $r) => $r->benefitText()),
                TextColumn::make('min_subtotal')->label('Koşullar')->wrap()
                    ->state(fn (Campaign $r) => $r->conditionsText() ?: '—'),
                TextColumn::make('used_count')->label('Kullanım')->numeric()
                    ->state(fn (Campaign $r) => $r->used_count.($r->total_limit ? ' / '.$r->total_limit : '')),
                TextColumn::make('status')->label('Durum')->badge()
                    ->state(fn (Campaign $r) => ! $r->is_active ? 'Pasif' : ($r->isLiveAt() ? 'Şu an geçerli' : 'Aktif · şu an dışı'))
                    ->color(fn (string $state) => match ($state) { 'Şu an geçerli' => 'success', 'Pasif' => 'gray', default => 'warning' }),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->filters([
                SelectFilter::make('type')->label('Tür')->options(Campaign::TYPES),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('3xl'),
                DeleteAction::make()->modalDescription('Kampanya silinir; geçmiş siparişlerdeki indirim kayıtları kalır.'),
            ])
            ->emptyStateHeading('Henüz kampanya yok')
            ->emptyStateDescription('"Kampanya önerileri" sayfası satış verilerinize göre hazır taslaklar sunar. Hiçbiri siz açmadan yayına girmez.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageCampaigns::route('/')];
    }
}
