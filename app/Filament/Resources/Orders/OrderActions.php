<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Models\Courier;
use App\Models\Order;
use App\Services\Calls\CallBridge;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * Liste ve detay sayfasında ortak kullanılan sipariş aksiyonları.
 */
class OrderActions
{
    public const CANCEL_REASONS = [
        'Ürün tükendi' => 'Ürün tükendi',
        'Restoran çok yoğun' => 'Restoran çok yoğun',
        'Restoran kapanmak üzere' => 'Restoran kapanmak üzere',
        'Adres teslimat bölgesi dışında' => 'Adres teslimat bölgesi dışında',
        'Müşteri iptal istedi' => 'Müşteri iptal istedi',
        'Diğer' => 'Diğer',
    ];

    /** Siparişi bir sonraki adıma taşır: Onayla → Hazırlamaya başla → Yola çıkar → Teslim edildi. */
    public static function advance(): Action
    {
        return Action::make('advance')
            ->label(fn (Order $record): string => match ($record->status->next()) {
                OrderStatus::Confirmed => 'Onayla',
                OrderStatus::Preparing => 'Hazırlamaya başla',
                OrderStatus::OnTheWay => 'Yola çıkar',
                OrderStatus::Delivered => 'Teslim edildi',
                default => '',
            })
            ->icon(fn (Order $record) => $record->status->next()?->getIcon())
            ->color(fn (Order $record): string => $record->status === OrderStatus::Pending ? 'success' : 'primary')
            ->button()
            ->visible(fn (Order $record): bool => $record->status->next() !== null)
            ->modalHeading(fn (Order $record): string => $record->status === OrderStatus::Pending
                ? "#{$record->order_number} siparişini onayla"
                : "#{$record->order_number}: {$record->status->next()?->getLabel()}")
            ->modalDescription(fn (Order $record): string => match (true) {
                $record->status === OrderStatus::Pending => 'Müşteriye tahmini teslim süresi gösterilecek.',
                $record->status->next() === OrderStatus::OnTheWay && $record->needsPosDevice() => 'Kapıda kredi kartı ödemesi: POS cihazını kuryeye vermeyi unutmayın!',
                default => 'Sipariş durumu güncellenecek ve müşteriye bildirilecek.',
            })
            ->modalIcon(fn (Order $record) => $record->status->next() === OrderStatus::OnTheWay && $record->needsPosDevice() ? Heroicon::OutlinedCreditCard : null)
            ->modalIconColor('warning')
            ->modalWidth('md')
            ->modalCancelActionLabel('Vazgeç')
            ->requiresConfirmation(fn (Order $record): bool => $record->status !== OrderStatus::Pending)
            ->schema(fn (Order $record): array => $record->status !== OrderStatus::Pending ? [] : [
                ToggleButtons::make('prep_minutes')
                    ->label('Tahmini teslim süresi')
                    ->options([15 => '15 dk', 20 => '20 dk', 30 => '30 dk', 45 => '45 dk', 60 => '60 dk'])
                    ->default(30)
                    ->inline()
                    ->required(),
            ])
            ->modalSubmitActionLabel(fn (Order $record): string => $record->status === OrderStatus::Pending ? 'Onayla' : 'Evet, güncelle')
            ->action(function (Order $record, array $data): void {
                $to = $record->status->next();
                $record->moveTo($to, prepMinutes: isset($data['prep_minutes']) ? (int) $data['prep_minutes'] : null);

                Notification::make()
                    ->success()
                    ->title("#{$record->order_number}: {$to->getLabel()}")
                    ->send();
            });
    }

    /** Siparişi restoranın kendi kuryesine atar ya da kuryeyi değiştirir. */
    public static function assignCourier(): Action
    {
        return Action::make('assignCourier')
            ->label(fn (Order $record): string => $record->courier_id ? 'Kuryeyi değiştir' : 'Kurye ata')
            ->icon(Heroicon::OutlinedTruck)
            ->color(fn (Order $record): string => $record->courier_id ? 'gray' : 'warning')
            ->visible(fn (Order $record): bool => $record->canAssignCourier())
            ->modalHeading(fn (Order $record): string => "#{$record->order_number}: kurye ata")
            ->modalDescription(fn (Order $record): string => "{$record->neighborhood}, {$record->district}".($record->needsPosDevice() ? ' · Kapıda kart: POS cihazı gerekli' : ''))
            ->modalWidth('md')
            ->modalCancelActionLabel('Vazgeç')
            ->fillForm(fn (Order $record): array => ['courier_id' => $record->courier_id])
            ->schema([
                Select::make('courier_id')
                    ->label('Kurye')
                    ->options(fn (): array => Courier::query()
                        ->where('is_active', true)
                        ->with('user')
                        ->get()
                        ->sortBy(fn (Courier $c): string => ($c->isOnline() ? '0' : '1').$c->fullName())
                        ->mapWithKeys(fn (Courier $c): array => [$c->id => $c->fullName().' · '.$c->availabilityLabel()])
                        ->all())
                    ->required()
                    ->native(false)
                    ->helperText(fn (): ?string => Courier::where('is_active', true)->exists()
                        ? 'Çevrimiçi kuryeler üstte. Kurye, siparişi kendi panelinde görür.'
                        : 'Aktif kuryeniz yok. Önce "Kuryeler" sayfasından kurye ekleyin.'),
            ])
            ->modalSubmitActionLabel('Ata')
            ->action(function (Order $record, array $data): void {
                $courier = Courier::with('user')->findOrFail($data['courier_id']);
                $record->assignCourier($courier);

                Notification::make()
                    ->success()
                    ->title("#{$record->order_number}: {$courier->fullName()} atandı")
                    ->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('İptal et')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Order $record): bool => $record->status->canBeCancelled())
            ->modalHeading(fn (Order $record): string => "#{$record->order_number} siparişini iptal et")
            ->modalDescription('İptal nedeni müşteriye gösterilir. Bu işlem geri alınamaz.')
            ->modalIcon(Heroicon::OutlinedExclamationTriangle)
            ->modalIconColor('danger')
            ->modalWidth('md')
            ->modalCancelActionLabel('Vazgeç')
            ->schema([
                Select::make('reason')
                    ->label('İptal nedeni')
                    ->options(self::CANCEL_REASONS)
                    ->required()
                    ->live(),
                Textarea::make('detail')
                    ->label('Açıklama')
                    ->rows(2)
                    ->maxLength(250)
                    ->visible(fn (Get $get): bool => $get('reason') === 'Diğer')
                    ->required(fn (Get $get): bool => $get('reason') === 'Diğer'),
            ])
            ->modalSubmitActionLabel('Siparişi iptal et')
            ->action(function (Order $record, array $data): void {
                $reason = $data['reason'] === 'Diğer' ? trim((string) $data['detail']) : $data['reason'];
                $record->moveTo(OrderStatus::Cancelled, $reason);

                Notification::make()
                    ->danger()
                    ->title("#{$record->order_number} iptal edildi")
                    ->send();
            });
    }

    /**
     * Müşteriyi numara gizli arar: önce restoranın telefonu çalar, açılınca müşteriye bağlanır.
     * Müşterinin numarası restorana hiçbir zaman gösterilmez.
     */
    public static function callCustomer(): Action
    {
        return Action::make('callCustomer')
            ->label('Müşteriyi ara')
            ->icon(Heroicon::OutlinedPhoneArrowUpRight)
            ->color('success')
            ->visible(fn (Order $record): bool => $record->canCallCustomer())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedPhone)
            ->modalIconColor('success')
            ->modalHeading(fn (Order $record): string => "{$record->user_full_name} aransın mı?")
            ->modalDescription('Önce sizin telefonunuz çalar; açınca müşteriye bağlanırsınız. Numaralar iki tarafa da gizli kalır.')
            ->modalSubmitActionLabel('Aramayı başlat')
            ->modalCancelActionLabel('Vazgeç')
            ->action(function (Order $record, CallBridge $calls): void {
                $key = 'order-call:'.$record->getKey();
                if (RateLimiter::tooManyAttempts($key, 3)) {
                    Notification::make()
                        ->warning()
                        ->title('Çok sık arama denendi')
                        ->body('Lütfen '.RateLimiter::availableIn($key).' saniye sonra tekrar deneyin.')
                        ->send();

                    return;
                }
                RateLimiter::hit($key, 60);

                $restaurantPhone = (string) Auth::user()?->phone;
                $result = $calls->connect($restaurantPhone, (string) $record->user_phone, [
                    'order_id' => $record->getKey(),
                    'order_number' => $record->order_number,
                    'restaurant_id' => $record->restaurant_id,
                ]);

                Notification::make()
                    ->status($result->ok ? 'success' : 'danger')
                    ->title($result->ok ? 'Arama başlatıldı' : 'Arama başlatılamadı')
                    ->body($result->message)
                    ->send();
            });
    }

    /**
     * Fişi termal yazıcıdan basar. Fiş sayfası gizli bir iframe'de açılıp yazdırılır.
     * Tarayıcı "kiosk printing" ile açıldıysa yazdırma penceresi çıkmadan varsayılan yazıcıya gider.
     */
    public static function printReceipt(): Action
    {
        return Action::make('printReceipt')
            ->label('Fiş yazdır')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->alpineClickHandler(fn (Order $record): string => sprintf(
                "window.tgPrintReceipt('%s')",
                addslashes(route('filament.restoran.orders.receipt', ['order' => $record])),
            ));
    }

    /** Yalnızca restoranın ve kuryenin gördüğü not. */
    public static function note(): Action
    {
        return Action::make('note')
            ->label('Restoran notu')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->modalHeading('Restoran notu')
            ->modalDescription('Müşteri görmez. Örn: "İçecekleri ayrı poşete koy".')
            ->modalWidth('md')
            ->modalCancelActionLabel('Vazgeç')
            ->fillForm(fn (Order $record): array => ['internal_restaurant_note' => $record->internal_restaurant_note])
            ->schema([
                Textarea::make('internal_restaurant_note')
                    ->hiddenLabel()
                    ->rows(3)
                    ->maxLength(1000),
            ])
            ->modalSubmitActionLabel('Kaydet')
            ->action(function (Order $record, array $data): void {
                $record->update(['internal_restaurant_note' => $data['internal_restaurant_note'] ?: null]);

                Notification::make()->success()->title('Not kaydedildi')->send();
            });
    }
}
