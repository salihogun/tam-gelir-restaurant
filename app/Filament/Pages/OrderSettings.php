<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Models\RestaurantOrderSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Restoranın sipariş kabul ayarları: manuel/otomatik onay, hazırlık süresi, ses, onaylanmayan sipariş uyarısı,
 * yoğunlukta otomatik kabulü durdurma ve eş zamanlı sipariş sınırı.
 */
class OrderSettings extends Page
{

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('settings');
    }
    protected static ?string $slug = 'siparis-ayarlari';

    protected static ?string $title = 'Sipariş ayarları';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 90;

    public ?array $data = [];

    private function settings(): RestaurantOrderSetting
    {
        return RestaurantOrderSetting::forRestaurant((int) Auth::user()->currentRestaurant()->id);
    }

    public function mount(): void
    {
        $this->form->fill($this->settings()->only([
            'accept_mode', 'auto_prep_minutes', 'sound_enabled', 'unaccepted_alert_minutes',
            'pause_auto_when_busy', 'busy_threshold', 'max_concurrent_orders', 'auto_print', 'receipt_copies', 'auto_assign_courier', 'external_courier_fallback',
        ]));
    }

    public function getSubheading(): ?string
    {
        $open = Order::query()->whereIn('status', RestaurantOrderSetting::OPEN_STATUSES)->count();
        $s = $this->settings();

        return "Şu an açık sipariş: {$open}".match (true) {
            $s->isFull($open) => ' · Sınır doldu, yeni sipariş alınmıyor',
            $s->isAuto() && ! $s->autoAcceptsNow($open) => ' · Yoğunluk nedeniyle otomatik kabul durdu',
            $s->isAuto() => ' · Otomatik kabul çalışıyor',
            default => ' · Manuel onay',
        };
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Sipariş onayı')
                ->description('Yeni siparişleri siz mi onaylıyorsunuz, yoksa otomatik mi kabul edilsin?')
                ->schema([
                    ToggleButtons::make('accept_mode')
                        ->hiddenLabel()
                        ->options(['manual' => 'Manuel onay', 'auto' => 'Otomatik kabul'])
                        ->icons(['manual' => Heroicon::OutlinedHandRaised, 'auto' => Heroicon::OutlinedBolt])
                        ->colors(['manual' => 'gray', 'auto' => 'success'])
                        ->inline()
                        ->live()
                        ->required(),
                    TextInput::make('auto_prep_minutes')
                        ->label('Otomatik kabul için hazırlık + teslim süresi')
                        ->helperText('Müşteriye gösterilen tahmini teslim süresi.')
                        ->suffix('dk')
                        ->integer()->minValue(5)->maxValue(180)
                        ->required()
                        ->visible(fn (Get $get): bool => $get('accept_mode') === 'auto'),
                ]),
            Section::make('Yoğunluk')
                ->schema([
                    Toggle::make('pause_auto_when_busy')
                        ->label('Restoran yoğunken otomatik kabulü durdur')
                        ->helperText('Açık sipariş sayısı aşağıdaki sayıya ulaşınca yeni siparişler manuel onaya düşer.')
                        ->live(),
                    TextInput::make('busy_threshold')
                        ->label('Yoğun sayılacak açık sipariş sayısı')
                        ->integer()->minValue(1)->maxValue(100)
                        ->required()
                        ->visible(fn (Get $get): bool => (bool) $get('pause_auto_when_busy')),
                    TextInput::make('max_concurrent_orders')
                        ->label('Maksimum eş zamanlı sipariş')
                        ->helperText('Bu kadar açık sipariş varken müşteriler yeni sipariş veremez ("Restoran çok yoğun"). Boş bırakın: sınırsız.')
                        ->integer()->minValue(1)->maxValue(200)
                        ->placeholder('Sınırsız'),
                ])->columns(1),
            Section::make('Kurye')
                ->schema([
                    Toggle::make('auto_assign_courier')
                        ->label('Kuryeyi otomatik ata')
                        ->helperText('Sipariş onaylanınca çevrimiçi kuryelerinizden en az işi olana atanır. Çevrimiçi kurye yoksa, biri mesaiye başlayınca atanır. Elle değiştirmek her zaman mümkündür.')
                        ->live(),
                    Toggle::make('external_courier_fallback')
                        ->label('Restoran kuryesi yoksa dış kuryeye başvur')
                        ->helperText('Yakında: bağımsız kurye ağı açıldığında kullanılabilecek.')
                        ->disabled()
                        ->visible(fn (Get $get): bool => (bool) $get('auto_assign_courier')),
                ]),
            Section::make('Fiş yazdırma')
                ->description('Sipariş fişi termal yazıcıdan kendiliğinden çıksın.')
                ->schema([
                    ToggleButtons::make('auto_print')
                        ->label('Otomatik yazdır')
                        ->options(['off' => 'Kapalı', 'new' => 'Sipariş gelince', 'accepted' => 'Sipariş onaylanınca'])
                        ->inline()
                        ->live()
                        ->required(),
                    TextInput::make('receipt_copies')
                        ->label('Kopya sayısı')
                        ->helperText('Örn. 2: biri mutfağa, biri paketin üstüne.')
                        ->integer()->minValue(1)->maxValue(3)
                        ->required()
                        ->visible(fn (Get $get): bool => $get('auto_print') !== 'off'),
                    View::make('filament.pages.partials.printer-device')
                        ->visible(fn (Get $get): bool => $get('auto_print') !== 'off'),
                ]),
            Section::make('Bildirimler')
                ->schema([
                    Toggle::make('sound_enabled')
                        ->label('Sipariş geldiğinde sesli bildirim')
                        ->helperText('Panel açıkken yeni siparişte zil çalar. Tarayıcı, sayfaya bir kez tıklanmadan ses çalmaz.'),
                    TextInput::make('unaccepted_alert_minutes')
                        ->label('Onaylanmayan sipariş uyarısı')
                        ->helperText('Yeni sipariş bu kadar dakika onaylanmazsa ekranda kırmızı uyarı çıkar ve zil tekrar çalar. 0: kapalı.')
                        ->suffix('dk')
                        ->integer()->minValue(0)->maxValue(60)
                        ->required(),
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
        $data['max_concurrent_orders'] = filled($data['max_concurrent_orders'] ?? null) ? (int) $data['max_concurrent_orders'] : null;

        $settings = $this->settings();
        $settings->fill($data)->save();

        Notification::make()->success()->title('Sipariş ayarları kaydedildi')->send();
    }
}
