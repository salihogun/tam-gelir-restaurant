<?php

namespace App\Filament\Pages;

use App\Models\DeliverySetting;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Teslimat ayarları: restoran adresi ve konumu, kurye ve temel getirme ücreti, minimum sepet, yakın / uzak bölge ve sepet tutarına göre ücret kademeleri.
 * Müşteri sitesinde getirme ücreti adresin restorana uzaklığına göre hesaplanır (tam-gelir DeliveryQuote).
 */
class DeliverySettings extends Page
{
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('settings');
    }

    protected static ?string $slug = 'teslimat-ayarlari';

    protected static ?string $title = 'Teslimat ayarları';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 91;

    public ?array $data = [];

    private const FIELDS = [
        'is_internal_active', 'internal_base_fee', 'is_external_active', 'external_base_fee', 'switch_to_external',
        'min_order_price', 'near_radius', 'far_radius', 'far_min_order_pct', 'far_fee_pct',
        'tiers_enabled', 'tiers_apply_to', 'tier_1_threshold', 'tier_1_pct', 'tier_2_threshold', 'tier_2_pct',
        'tier_3_threshold', 'tier_3_pct', 'tier_over_pct',
    ];

    private function restaurant()
    {
        return Auth::user()->currentRestaurant();
    }

    private function settings(): DeliverySetting
    {
        return DeliverySetting::forRestaurant((int) $this->restaurant()->id);
    }

    private static function validCoord($lat, $lng): bool
    {
        return abs((float) $lat) > 0.0001 && abs((float) $lng) > 0.0001 && abs((float) $lat) <= 90 && abs((float) $lng) <= 180
            && ! ((float) $lat == 12.0 && (float) $lng == 12.0);
    }

    public function mount(): void
    {
        $r = $this->restaurant();
        $valid = self::validCoord($r->lat, $r->lng);
        $this->form->fill($this->settings()->only(self::FIELDS) + [
            'lat' => $valid ? (float) $r->lat : null,
            'lng' => $valid ? (float) $r->lng : null,
            'city' => $r->city ?: null,
            'district' => $r->district ?: null,
            'neighborhood' => $r->neighborhood ?: null,
            'address_detail' => $r->address_detail,
        ]);
    }

    public function getSubheading(): ?string
    {
        $r = $this->restaurant();

        return self::validCoord($r->lat, $r->lng)
            ? 'Getirme ücreti, müşteri adresinin restoranınıza kuş uçuşu uzaklığına göre hesaplanır.'
            : 'Restoran konumu girilmemiş: bölge kuralları uygulanmaz, her adrese temel ücret alınır.';
    }

    public function form(Schema $schema): Schema
    {
        $pct = fn (string $name, string|\Closure $label) => TextInput::make($name)->label($label)->prefix('%')->integer()->minValue(0)->maxValue(100)->required();

        return $schema->statePath('data')->components([
            Section::make('Restoran adresi ve konumu')
                ->description('Adres kuryeye ve sipariş fişlerine yazılır; konum getirme ücreti ve teslimat bölgesi hesabında kullanılır.')
                ->schema([
                    Grid::make(3)->schema([
                        Select::make('city')->label('İl')->required()->live()
                            ->options(fn () => DB::table('cities')->orderBy('name')->pluck('name', 'id')->all())
                            ->afterStateUpdated(function (Set $set): void {
                                $set('district', null);
                                $set('neighborhood', null);
                            }),
                        Select::make('district')->label('İlçe')->required()->live()
                            ->options(fn (Get $get) => $get('city') ? DB::table('districts')->where('city_id', $get('city'))->orderBy('name')->pluck('name', 'id')->all() : [])
                            ->afterStateUpdated(fn (Set $set) => $set('neighborhood', null)),
                        Select::make('neighborhood')->label('Mahalle')->searchable()->placeholder('Seçin (isteğe bağlı)')
                            ->options(fn (Get $get) => $get('district') ? DB::table('neighborhoods as n')->join('localities as l', 'l.id', '=', 'n.locality_id')
                                ->where('l.district_id', $get('district'))->orderBy('n.name')->pluck('n.name', 'n.id')->all() : []),
                    ]),
                    Textarea::make('address_detail')->label('Açık adres')->required()->rows(2)->maxLength(500)
                        ->placeholder('Cadde / sokak, bina no, kat, tarif'),
                    Grid::make(2)->schema([
                        TextInput::make('lat')->label('Restoran enlemi')->numeric()->minValue(-90)->maxValue(90)->placeholder('41.0151'),
                        TextInput::make('lng')->label('Restoran boylamı')->numeric()->minValue(-180)->maxValue(180)->placeholder('28.9795'),
                    ]),
                    Text::make('Google Haritalar\'da restoranınıza sağ tıklayın, en üstteki koordinatı kopyalayın (ör. 40.9876, 29.0254).'),
                ]),
            Section::make('Kurye ve getirme ücreti')
                ->description('Siparişi kim götürüyor, müşteriden ne kadar alınır?')
                ->schema([
                    Grid::make(2)->schema([
                        Toggle::make('is_internal_active')->label('Kendi kuryem')->live(),
                        TextInput::make('internal_base_fee')->label('Kendi kurye getirme ücreti')->suffix('₺')->numeric()->minValue(0)->maxValue(1000)->required()
                            ->visible(fn (Get $get): bool => (bool) $get('is_internal_active')),
                        Toggle::make('is_external_active')->label('Dış kurye')->live(),
                        TextInput::make('external_base_fee')->label('Dış kurye getirme ücreti')->suffix('₺')->numeric()->minValue(0)->maxValue(1000)->required()
                            ->visible(fn (Get $get): bool => (bool) $get('is_external_active')),
                    ]),
                    Toggle::make('switch_to_external')
                        ->label('Yoğunken dış kuryeye geç')
                        ->helperText('Açık sipariş sayısı "Sipariş ayarları"ndaki yoğunluk sınırına ulaşınca dış kurye ücreti uygulanır.')
                        ->visible(fn (Get $get): bool => $get('is_internal_active') && $get('is_external_active')),
                    TextInput::make('min_order_price')->label('Minimum sepet tutarı')->suffix('₺')->numeric()->minValue(0)->maxValue(5000)->required(),
                ]),
            Section::make('Teslimat bölgesi')
                ->description('Restoran konumundan uzaklığa göre yarıçaplar. Yakın bölgede temel kurallar, uzak bölgede sizin belirlediğiniz artışlar geçerli; uzak bölge dışına teslimat yapılmaz.')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('near_radius')->label('Yakın bölge yarıçapı')->suffix('km')->numeric()->minValue(0.5)->maxValue(50)->required(),
                        TextInput::make('far_radius')->label('Uzak bölge yarıçapı (en fazla)')->suffix('km')->numeric()->minValue(0.5)->maxValue(100)->required(),
                        TextInput::make('far_min_order_pct')->label('Uzak bölgede minimum sepet artışı')->prefix('%')->integer()->minValue(0)->maxValue(300)->required()
                            ->helperText('Örn. %20: 250 ₺ → 300 ₺'),
                        TextInput::make('far_fee_pct')->label('Uzak bölgede getirme ücreti artışı')->prefix('%')->integer()->minValue(0)->maxValue(300)->required()
                            ->helperText('Örn. %50: 40 ₺ → 60 ₺'),
                    ]),
                ]),
            Section::make('Sepet tutarına göre getirme ücreti')
                ->description('Sepet büyüdükçe getirme ücretinin müşteriden alınan payı düşer. Örn. 250 ₺ altı %100, 250–500 ₺ arası %50, 500 ₺ ve üstü %25.')
                ->schema([
                    Toggle::make('tiers_enabled')->label('Kademeli getirme ücreti')->live(),
                    ToggleButtons::make('tiers_apply_to')
                        ->label('Hangi kuryede uygulansın?')
                        ->options(['internal' => 'Kendi kuryem', 'external' => 'Dış kurye', 'both' => 'İkisinde de'])
                        ->inline()->required()
                        ->visible(fn (Get $get): bool => (bool) $get('tiers_enabled')),
                    Grid::make(2)->visible(fn (Get $get): bool => (bool) $get('tiers_enabled'))->schema([
                        TextInput::make('tier_1_threshold')->label('1. kademe: sepet bu tutarın altında')->suffix('₺')->numeric()->minValue(0)->required(),
                        $pct('tier_1_pct', '1. kademede müşteri payı'),
                        TextInput::make('tier_2_threshold')->label('2. kademe: sepet bu tutarın altında')->suffix('₺')->numeric()->minValue(0)->required(),
                        $pct('tier_2_pct', '2. kademede müşteri payı'),
                        TextInput::make('tier_3_threshold')->label('3. kademe: sepet bu tutarın altında')->suffix('₺')->numeric()->minValue(0)
                            ->placeholder('Boş bırakılabilir')->live(onBlur: true),
                        $pct('tier_3_pct', fn (Get $get) => filled($get('tier_3_threshold')) ? '3. kademede müşteri payı' : '2. kademe tutarı ve üstünde müşteri payı'),
                        $pct('tier_over_pct', '3. kademe tutarı ve üstünde müşteri payı')
                            ->helperText('%0: getirme ücretsiz')
                            ->visible(fn (Get $get): bool => filled($get('tier_3_threshold'))),
                    ]),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Kaydet')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        if (! ($data['is_internal_active'] ?? false) && ! ($data['is_external_active'] ?? false)) {
            throw ValidationException::withMessages(['data.is_internal_active' => 'En az bir kurye türü açık olmalı.']);
        }
        if ((float) $data['far_radius'] < (float) $data['near_radius']) {
            throw ValidationException::withMessages(['data.far_radius' => 'Uzak bölge yarıçapı yakın bölgeden küçük olamaz.']);
        }
        if (($data['tiers_enabled'] ?? false)) {
            $t3 = filled($data['tier_3_threshold'] ?? null) ? (float) $data['tier_3_threshold'] : null;
            if ((float) $data['tier_2_threshold'] <= (float) $data['tier_1_threshold'] || ($t3 !== null && $t3 <= (float) $data['tier_2_threshold'])) {
                throw ValidationException::withMessages(['data.tier_2_threshold' => 'Kademe tutarları artan sırada olmalı.']);
            }
        }
        $hasLat = filled($data['lat'] ?? null);
        if ($hasLat !== filled($data['lng'] ?? null)) {
            throw ValidationException::withMessages(['data.lng' => 'Enlem ve boylamı birlikte girin.']);
        }

        $settings = $this->settings();
        $values = collect($data)->only(self::FIELDS)->all();
        $values['tier_3_threshold'] = filled($values['tier_3_threshold'] ?? null) ? (float) $values['tier_3_threshold'] : null;
        // Kapalı alanlar formdan gelmez; mevcut değerler korunur.
        $settings->fill(array_filter($values, fn ($v, $k) => $v !== null || $k === 'tier_3_threshold', ARRAY_FILTER_USE_BOTH))->save();

        $district = (int) $data['district'];
        if (! DB::table('districts')->where('id', $district)->where('city_id', (int) $data['city'])->exists()) {
            throw ValidationException::withMessages(['data.district' => 'Seçilen ilçe bu ile ait değil.']);
        }
        $neighborhood = (int) ($data['neighborhood'] ?? 0);
        if ($neighborhood && ! DB::table('neighborhoods as n')->join('localities as l', 'l.id', '=', 'n.locality_id')
            ->where('n.id', $neighborhood)->where('l.district_id', $district)->exists()) {
            $neighborhood = 0;
        }

        $address = [
            'city' => (int) $data['city'],
            'district' => $district,
            'neighborhood' => $neighborhood,
            'address_detail' => trim((string) $data['address_detail']),
        ];
        if ($hasLat) {
            $address += ['lat' => (float) $data['lat'], 'lng' => (float) $data['lng']];
        }
        $this->restaurant()->forceFill($address)->save();

        Notification::make()->success()->title('Teslimat ayarları kaydedildi')->send();
    }
}
