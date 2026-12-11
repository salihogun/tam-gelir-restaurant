<?php

namespace App\Filament\Kurye\Pages;

use App\Enums\CourierType;
use App\Enums\OrderStatus;
use App\Models\Courier;
use App\Models\Delivery;
use App\Services\Calls\CallBridge;
use App\Services\Couriers\CourierAutoAssign;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Kuryenin tek ekranı: çevrimiçi/çevrimdışı, atanan siparişler (kart), teslim al, müşteriyi ara, teslim et.
 * Delivery modeli yalnızca giriş yapan kuryeye atanmış siparişleri döndürür.
 */
class Deliveries extends Page
{
    protected static ?string $slug = 'teslimatlar';

    protected static ?string $title = 'Teslimatlarım';

    protected static ?string $navigationLabel = 'Teslimatlarım';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected string $view = 'filament.kurye.deliveries';

    public string $tab = 'aktif';

    public function courier(): Courier
    {
        return Auth::user()->courier;
    }

    public function getSubheading(): ?string
    {
        $courier = $this->courier();

        return $courier->fullName().' · '.($courier->isOnline() ? 'Çevrimiçi' : 'Çevrimdışı');
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['aktif', 'bugun', 'gecmis'], true) ? $tab : 'aktif';
    }

    /** @return Collection<int, Delivery> */
    public function deliveries(): Collection
    {
        $query = Delivery::query()->with(['items', 'restaurant']);

        return match ($this->tab) {
            'bugun' => $query->where('status', OrderStatus::Delivered)->whereDate('delivered_at', today())->latest('delivered_at')->get(),
            'gecmis' => $query->whereIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled])->latest('updated_at')->limit(50)->get(),
            default => $query->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::OnTheWay])
                ->orderByRaw('status = ? desc', [OrderStatus::OnTheWay->value])->orderBy('courier_assigned_at')->get(),
        };
    }

    /** @return array{active:int, today:int, month:?int} */
    public function stats(): array
    {
        $courier = $this->courier();

        return [
            'active' => Delivery::query()->whereIn('status', [1, 2, 3])->count(),
            'today' => Delivery::query()->where('status', OrderStatus::Delivered)->whereDate('delivered_at', today())->count(),
            'month' => $courier->earnings_enabled
                ? Delivery::query()->where('status', OrderStatus::Delivered)->where('courier_earning_counted', true)
                    ->where('delivered_at', '>=', now()->startOfMonth())->count()
                : null,
        ];
    }

    public function isFreelance(): bool
    {
        return $this->courier()->courier_type !== CourierType::Restaurant;
    }

    protected function getViewData(): array
    {
        return [
            'courier' => $this->courier(),
            'deliveries' => $this->isFreelance() ? collect() : $this->deliveries(),
            'stats' => $this->stats(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [$this->toggleOnlineAction()];
    }

    public function toggleOnlineAction(): Action
    {
        $online = $this->courier()->isOnline();

        return Action::make('toggleOnline')
            ->label($online ? 'Mesaiyi bitir' : 'Mesaiye başla')
            ->icon($online ? Heroicon::OutlinedPause : Heroicon::OutlinedPlay)
            ->color($online ? 'gray' : 'success')
            ->action(function (): void {
                $courier = $this->courier();
                $courier->forceFill([
                    'status' => $courier->isOnline() ? 'offline' : 'active',
                    'last_status_at' => now(),
                ])->save();

                // Mesaiye başlayınca bekleyen siparişler (otomatik atama açıksa) hemen dağıtılır.
                $assigned = $courier->isOnline() ? CourierAutoAssign::sweep((int) $courier->restaurant_id) : 0;

                Notification::make()->success()
                    ->title($courier->isOnline() ? 'Çevrimiçisin, restoran sana sipariş atayabilir' : 'Çevrimdışısın')
                    ->body($assigned ? "{$assigned} sipariş otomatik atandı." : null)
                    ->send();
            });
    }

    private function delivery(array $arguments): Delivery
    {
        return Delivery::query()->where('unique_code', (string) ($arguments['order'] ?? ''))->firstOrFail();
    }

    /** Restorandan paketi aldım: sipariş "Yolda" olur. */
    public function pickUpAction(): Action
    {
        return Action::make('pickUp')
            ->label('Paketi aldım, yola çıkıyorum')
            ->icon(Heroicon::OutlinedTruck)
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => '#'.$this->delivery($arguments)->order_number.' teslim alındı mı?')
            ->modalDescription(fn (array $arguments): string => $this->delivery($arguments)->needsPosDevice()
                ? 'Kapıda kredi kartı ödemesi: POS cihazını yanına almayı unutma!'
                : 'Müşteriye siparişinin yola çıktığı bildirilecek.')
            ->modalIcon(fn (array $arguments) => $this->delivery($arguments)->needsPosDevice() ? Heroicon::OutlinedCreditCard : Heroicon::OutlinedTruck)
            ->modalIconColor('warning')
            ->modalSubmitActionLabel('Yola çıktım')
            ->modalCancelActionLabel('Vazgeç')
            ->action(function (array $arguments): void {
                $order = $this->delivery($arguments);
                if (! in_array($order->status, [OrderStatus::Confirmed, OrderStatus::Preparing], true)) {
                    Notification::make()->warning()->title('Bu sipariş zaten yolda ya da kapandı')->send();

                    return;
                }
                $order->moveTo(OrderStatus::OnTheWay, 'Kurye teslim aldı');
                Notification::make()->success()->title("#{$order->order_number} yolda")->send();
            });
    }

    /** Müşterinin söylediği 4 haneli kodla teslim. Ödenmemişse tahsilat onayı da istenir. */
    public function deliverAction(): Action
    {
        return Action::make('deliver')
            ->label('Teslim et')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->modalHeading(fn (array $arguments): string => '#'.$this->delivery($arguments)->order_number.' teslim')
            ->modalDescription('Müşteriden 4 haneli teslimat kodunu iste.')
            ->modalWidth('sm')
            ->schema(fn (array $arguments): array => array_values(array_filter([
                $this->delivery($arguments)->delivery_verification_code
                    ? TextInput::make('code')->label('Teslimat kodu')->required()->length(4)->numeric()
                        ->extraInputAttributes(['inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'style' => 'letter-spacing:.4em;font-size:1.4rem;text-align:center'])
                    : null,
                ! $this->delivery($arguments)->is_paid
                    ? Checkbox::make('collected')->label(fn (): string => 'Ödemeyi aldım: '.number_format((float) $this->delivery($arguments)->total_price, 2, ',', '.').' ₺ ('.$this->delivery($arguments)->payment_method.')')->accepted()
                    : null,
            ])))
            ->modalSubmitActionLabel('Teslim edildi')
            ->modalCancelActionLabel('Vazgeç')
            ->action(function (array $arguments, array $data): void {
                $order = $this->delivery($arguments);
                if ($order->status !== OrderStatus::OnTheWay) {
                    Notification::make()->warning()->title('Önce paketi teslim aldığını işaretle')->send();

                    return;
                }

                $key = 'deliver-code:'.$order->getKey();
                if (RateLimiter::tooManyAttempts($key, 5)) {
                    throw ValidationException::withMessages(['mountedActions.0.data.code' => 'Çok fazla hatalı deneme. '.RateLimiter::availableIn($key).' sn sonra tekrar dene.']);
                }
                if ($order->delivery_verification_code && ! hash_equals((string) $order->delivery_verification_code, trim((string) ($data['code'] ?? '')))) {
                    RateLimiter::hit($key, 300);
                    throw ValidationException::withMessages(['mountedActions.0.data.code' => 'Kod hatalı, müşteriden tekrar iste.']);
                }
                RateLimiter::clear($key);

                if (! $order->is_paid) {
                    $order->forceFill(['is_paid' => true])->save();
                }
                $order->moveTo(OrderStatus::Delivered, 'Kurye teslim etti (kod doğrulandı)');

                Notification::make()->success()->title("#{$order->order_number} teslim edildi 🎉")->send();
            });
    }

    /** Numara gizli arama: önce kuryenin telefonu çalar, açınca müşteriye bağlanır. */
    public function callCustomerAction(): Action
    {
        return Action::make('callCustomer')
            ->label('Ara')
            ->icon(Heroicon::OutlinedPhone)
            ->color('gray')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedPhone)
            ->modalIconColor('success')
            ->modalHeading('Müşteri aransın mı?')
            ->modalDescription('Önce senin telefonun çalar; açınca müşteriye bağlanırsın. Numaralar iki tarafa da gizli kalır.')
            ->modalSubmitActionLabel('Aramayı başlat')
            ->modalCancelActionLabel('Vazgeç')
            ->action(function (array $arguments, CallBridge $calls): void {
                $order = $this->delivery($arguments);
                if (! $order->canCallCustomer()) {
                    Notification::make()->warning()->title('Bu sipariş için arama kapandı')->send();

                    return;
                }
                $key = 'courier-call:'.$order->getKey();
                if (RateLimiter::tooManyAttempts($key, 3)) {
                    Notification::make()->warning()->title('Çok sık arama denendi')->body(RateLimiter::availableIn($key).' sn sonra tekrar dene.')->send();

                    return;
                }
                RateLimiter::hit($key, 60);

                $result = $calls->connect((string) Auth::user()->phone, (string) $order->user_phone, [
                    'order_id' => $order->getKey(),
                    'order_number' => $order->order_number,
                    'courier_id' => $order->courier_id,
                ]);

                Notification::make()->status($result->ok ? 'success' : 'danger')
                    ->title($result->ok ? 'Arama başlatıldı' : 'Arama başlatılamadı')
                    ->body($result->message)->send();
            });
    }
}
