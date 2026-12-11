<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Filament\Resources\Orders\OrderActions;
use App\Filament\Pages\CustomerDetail;
use App\Models\Order;
use App\Services\Customers\CustomerHistory;
use App\Models\OrderItem;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        self::lateWarning(),
                        self::posReminder(),
                        self::itemsSection(),
                        self::totalsSection(),
                        self::historySection(),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        self::customerSection(),
                        self::courierSection(),
                        self::addressSection(),
                        self::paymentSection(),
                        self::timesSection(),
                    ]),
            ]);
    }

    private static function lateWarning(): Callout
    {
        return Callout::make(fn (Order $record): string => "Sipariş gecikti ({$record->lateMinutes()} dk)")
            ->description(fn (Order $record): string => 'Tahmini teslim saati '.$record->estimated_delivery_time?->format('H:i').' idi. Gerekirse müşteriyi arayıp bilgi verin.')
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->danger()
            ->visible(fn (Order $record): bool => $record->isLate());
    }

    private static function posReminder(): Callout
    {
        return Callout::make('POS cihazını unutmayın')
            ->description('Müşteri kapıda kredi kartıyla ödeyecek. Kurye yola çıkmadan önce POS cihazını yanına almalı.')
            ->icon(Heroicon::OutlinedCreditCard)
            ->warning()
            ->visible(fn (Order $record): bool => $record->needsPosDevice() && $record->status->isOpen());
    }

    private static function itemsSection(): Section
    {
        return Section::make('Ürünler')
            ->icon(Heroicon::OutlinedShoppingBag)
            ->schema([
                RepeatableEntry::make('items')
                    ->hiddenLabel()
                    ->table([
                        TableColumn::make('Ürün'),
                        TableColumn::make('Adet')->width('70px'),
                        TableColumn::make('Birim')->width('110px'),
                        TableColumn::make('Tutar')->width('110px'),
                    ])
                    ->schema([
                        TextEntry::make('menu_name')
                            ->weight('medium')
                            ->belowContent(fn (OrderItem $record) => view('filament.orders.item-details', ['item' => $record])),
                        TextEntry::make('quantity')
                            ->formatStateUsing(fn ($state): string => $state.' ×')
                            ->weight('bold')
                            ->size('lg'),
                        TextEntry::make('unit_price')->money('TRY', locale: 'tr'),
                        TextEntry::make('subtotal')->money('TRY', locale: 'tr')->weight('medium'),
                    ]),
            ]);
    }

    private static function totalsSection(): Section
    {
        return Section::make('Tutar')
            ->columns(['sm' => 2, 'lg' => 4])
            ->schema([
                TextEntry::make('subtotal')->label('Ara toplam')->money('TRY', locale: 'tr'),
                TextEntry::make('discount_amount')
                    ->label(fn (Order $record): string => $record->coupon_code ? "İndirim ({$record->coupon_code})" : 'İndirim')
                    ->formatStateUsing(fn ($state): string => '-'.number_format((float) $state, 2, ',', '.').' ₺')
                    ->color('success')
                    ->visible(fn (Order $record): bool => (float) $record->discount_amount > 0),
                TextEntry::make('campaign_lines')
                    ->label('Uygulanan kampanyalar')
                    ->state(fn (Order $record): array => collect($record->campaign_summary ?? [])
                        ->map(fn (array $l): string => $l['label'].((float) ($l['amount'] ?? 0) > 0 ? ' · -'.number_format((float) $l['amount'], 2, ',', '.').' ₺' : ''))
                        ->all())
                    ->listWithLineBreaks()
                    ->columnSpanFull()
                    ->visible(fn (Order $record): bool => ! empty($record->campaign_summary)),
                TextEntry::make('delivery_fee')->label('Teslimat ücreti')->money('TRY', locale: 'tr'),
                TextEntry::make('tip_amount')
                    ->label('Bahşiş')
                    ->money('TRY', locale: 'tr')
                    ->visible(fn (Order $record): bool => (float) $record->tip_amount > 0),
                TextEntry::make('total_price')
                    ->label('Genel toplam')
                    ->money('TRY', locale: 'tr')
                    ->weight('bold')
                    ->size('lg'),
            ]);
    }

    private static function historySection(): Section
    {
        return Section::make('Sipariş geçmişi')
            ->icon(Heroicon::OutlinedClock)
            ->collapsible()
            ->schema([
                RepeatableEntry::make('logs')
                    ->hiddenLabel()
                    ->placeholder('Henüz işlem yapılmadı.')
                    ->table([
                        TableColumn::make('Durum')->width('150px'),
                        TableColumn::make('Kim')->width('100px'),
                        TableColumn::make('Not'),
                        TableColumn::make('Zaman')->width('130px'),
                    ])
                    ->schema([
                        TextEntry::make('to_status_label')->badge()->color('gray'),
                        TextEntry::make('actor_label'),
                        TextEntry::make('log_note')->placeholder('—'),
                        TextEntry::make('created_at')->dateTime('d.m H:i'),
                    ]),
            ]);
    }

    private static function customerSection(): Section
    {
        return Section::make('Müşteri')
            ->icon(Heroicon::OutlinedUser)
            ->headerActions([OrderActions::callCustomer()->button()->size('sm')])
            ->schema([
                TextEntry::make('user_full_name')->hiddenLabel()->weight('medium'),
                TextEntry::make('phone_hidden')
                    ->hiddenLabel()
                    ->state('Numara gizli')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('gray')
                    ->size('sm')
                    ->helperText('Arama platform üzerinden yapılır.'),
                TextEntry::make('customer_history')
                    ->hiddenLabel()
                    ->state(function (Order $record): ?string {
                        if (! $record->user_id) {
                            return null;
                        }
                        $h = CustomerHistory::summary($record->user_id, exceptOrderId: $record->id);
                        if ($h['orders'] === 0) {
                            return 'İlk siparişi 🎉';
                        }

                        return "{$h['segment']} · daha önce {$h['orders']} sipariş · ".number_format($h['spent'], 2, ',', '.').' ₺'
                            .($h['cancelled'] ? " · {$h['cancelled']} iptal" : '');
                    })
                    ->icon(Heroicon::OutlinedClock)
                    ->color('info')
                    ->size('sm')
                    ->url(fn (Order $record): ?string => $record->user_id && auth()->user()->hasPermission('customers')
                        ? CustomerDetail::getUrl(['customer' => CustomerHistory::key($record->restaurant_id, $record->user_id)])
                        : null),
            ]);
    }

    private static function courierSection(): Section
    {
        return Section::make('Kurye')
            ->icon(Heroicon::OutlinedTruck)
            ->headerActions([OrderActions::assignCourier()->button()->size('sm')])
            ->schema([
                TextEntry::make('courier_name')
                    ->hiddenLabel()
                    ->state(fn (Order $record): ?string => $record->courier?->fullName())
                    ->placeholder('Henüz kurye atanmadı')
                    ->weight('medium')
                    ->helperText(fn (Order $record): ?string => $record->courier
                        ? $record->courier->vehicle_type->getLabel().' · '.$record->courier->availabilityLabel()
                            .($record->courier_assigned_at ? ' · atandı '.$record->courier_assigned_at->format('H:i') : '')
                        : null),
                TextEntry::make('courier_earning')
                    ->hiddenLabel()
                    ->visible(fn (Order $record): bool => $record->status === \App\Enums\OrderStatus::Delivered && $record->courier_id !== null)
                    ->state(fn (Order $record): string => $record->courier_earning_counted ? 'Hak edişe sayıldı' : 'Hak edişe sayılmadı')
                    ->badge()
                    ->color(fn (Order $record): string => $record->courier_earning_counted ? 'success' : 'gray'),
            ]);
    }

    private static function addressSection(): Section
    {
        return Section::make('Teslimat adresi')
            ->icon(Heroicon::OutlinedMapPin)
            ->schema([
                TextEntry::make('address_title')->hiddenLabel()->badge()->color('gray')->placeholder('Adres'),
                TextEntry::make('delivery_address')->hiddenLabel(),
                TextEntry::make('neighborhood')
                    ->hiddenLabel()
                    ->color('gray')
                    ->formatStateUsing(fn (Order $record): string => "{$record->neighborhood}, {$record->district} / {$record->city}"),
                TextEntry::make('customer_note')
                    ->label('Müşteri notu')
                    ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                    ->color('warning')
                    ->visible(fn (Order $record): bool => filled($record->customer_note)),
                TextEntry::make('internal_restaurant_note')
                    ->label('Restoran notu')
                    ->visible(fn (Order $record): bool => filled($record->internal_restaurant_note)),
            ]);
    }

    private static function paymentSection(): Section
    {
        return Section::make('Ödeme')
            ->icon(Heroicon::OutlinedCreditCard)
            ->columns(2)
            ->schema([
                TextEntry::make('payment_method')->label('Yöntem'),
                IconEntry::make('is_paid')->label('Ödendi')->boolean(),
                TextEntry::make('requires_invoice')
                    ->label('Fatura')
                    ->formatStateUsing(fn (Order $record): string => $record->invoice_type ? 'Kurumsal fatura istendi' : 'Bireysel fatura istendi')
                    ->visible(fn (Order $record): bool => $record->requires_invoice)
                    ->columnSpanFull(),
            ]);
    }

    private static function timesSection(): Section
    {
        return Section::make('Zamanlar')
            ->icon(Heroicon::OutlinedClock)
            ->columns(2)
            ->schema([
                TextEntry::make('created_at')->label('Sipariş')->dateTime('H:i'),
                TextEntry::make('estimated_delivery_time')->label('Tahmini teslim')->dateTime('H:i')->placeholder('—'),
                TextEntry::make('shipped_at')->label('Yola çıktı')->dateTime('H:i')->placeholder('—'),
                TextEntry::make('delivered_at')->label('Teslim edildi')->dateTime('H:i')->placeholder('—'),
                TextEntry::make('cancel_reason')
                    ->label('İptal nedeni')
                    ->color('danger')
                    ->visible(fn (Order $record): bool => filled($record->cancel_reason))
                    ->columnSpanFull(),
            ]);
    }
}
