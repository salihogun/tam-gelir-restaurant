<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderActions;
use App\Models\Order;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withSum('items', 'quantity')->with('courier.user'))
            ->poll('10s')
            // Satır rengi: gecikti (kırmızı) > onay bekliyor (mavi) > onaylandı, hazırlanmaya alınmadı (turuncu) > hazırlanıyor (mor) > yolda (pembe) > teslim edildi (yeşil) > iptal (soluk kırmızı)
            ->recordClasses(fn (Order $record): ?string => match (true) {
                $record->isLate() => 'tg-order-late',
                $record->status === OrderStatus::Pending => 'tg-order-pending',
                $record->status === OrderStatus::Confirmed => 'tg-order-confirmed',
                $record->status === OrderStatus::Preparing => 'tg-order-preparing',
                $record->status === OrderStatus::OnTheWay => 'tg-order-on-the-way',
                $record->status === OrderStatus::Delivered => 'tg-order-delivered',
                $record->status === OrderStatus::Cancelled => 'tg-order-cancelled',
                default => null,
            })
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Order $record): string => route('filament.restoran.resources.siparisler.view', $record))
            ->columns([
                TextColumn::make('order_number')
                    ->label('Sipariş')
                    ->formatStateUsing(fn (string $state): string => '#'.$state)
                    ->weight('medium')
                    ->searchable()
                    ->description(fn (Order $record): string => $record->created_at->format('H:i').' · '.$record->created_at->diffForHumans()),
                TextColumn::make('status')
                    ->label('Durum')
                    ->badge()
                    ->description(function (Order $record): ?HtmlString {
                        $lines = [];
                        if ($record->status->isOpen() && $record->estimated_delivery_time !== null) {
                            $lines[] = 'Teslim ~'.$record->estimated_delivery_time->format('H:i');
                        }
                        if ($record->isLate()) {
                            $lines[] = '<span class="tg-late-text">'.$record->lateMinutes().' dk gecikti</span>';
                        }
                        // Kurye: atanmışsa adı, onaylı açık siparişte atanmamışsa uyarı.
                        if ($record->courier) {
                            $lines[] = '<span class="tg-courier-text">🛵 '.e($record->courier->fullName()).'</span>';
                        } elseif ($record->canAssignCourier()) {
                            $lines[] = '<span class="tg-courier-missing">Kurye atanmadı</span>';
                        }

                        return $lines ? new HtmlString(implode('<br>', $lines)) : null;
                    }),
                TextColumn::make('user_full_name')
                    ->label('Müşteri')
                    ->searchable(),
                TextColumn::make('neighborhood')
                    ->label('Teslimat')
                    ->formatStateUsing(fn (Order $record): string => "{$record->neighborhood}, {$record->district}")
                    ->description(fn (Order $record): ?string => $record->customer_note ? 'Not: '.$record->customer_note : null)
                    ->wrap(),
                TextColumn::make('total_price')
                    ->label('Tutar')
                    ->money('TRY', locale: 'tr')
                    ->weight('medium')
                    ->sortable()
                    ->wrap()
                    ->icon(fn (Order $record) => $record->needsPosDevice() && $record->status->isOpen() ? Heroicon::OutlinedCreditCard : null)
                    ->iconColor('warning')
                    ->iconPosition('after')
                    ->tooltip(fn (Order $record): ?string => $record->needsPosDevice() && $record->status->isOpen() ? 'Kapıda kredi kartı: POS cihazı götürülmeli' : null)
                    ->description(fn (Order $record): string => (int) $record->items_sum_quantity.' ürün · '.$record->payment_method
                        .($record->is_paid ? ' · ödendi' : '')
                        .($record->needsPosDevice() && $record->status->isOpen() ? ' · POS götürün' : '')),
            ])
            ->filters([
                Filter::make('today')
                    ->label('Sadece bugün')
                    ->query(fn (Builder $query) => $query->whereDate('created_at', today())),
            ])
            ->recordActions([
                OrderActions::advance(),
                ActionGroup::make([
                    ViewAction::make()->label('Detay'),
                    OrderActions::assignCourier(),
                    OrderActions::printReceipt(),
                    OrderActions::callCustomer(),
                    OrderActions::note(),
                    OrderActions::cancel(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-shopping-bag')
            ->emptyStateHeading('Bu listede sipariş yok')
            ->emptyStateDescription('Yeni siparişler geldiğinde burada görünür; sayfa her 10 saniyede kendini yeniler.');
    }
}
