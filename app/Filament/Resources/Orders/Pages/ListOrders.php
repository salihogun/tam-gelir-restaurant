<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Pages\Kitchen;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Gelen Siparişler';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kitchen')
                ->label('Mutfak ekranı')
                ->icon(Heroicon::OutlinedFire)
                ->color('gray')
                ->url(Kitchen::getUrl(), shouldOpenInNewTab: true)
                ->visible(fn (): bool => Kitchen::canAccess()),
        ];
    }

    public function getTabs(): array
    {
        $counts = Order::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $count = fn (OrderStatus ...$statuses): int => collect($statuses)->sum(fn (OrderStatus $s) => (int) ($counts[$s->value] ?? 0));
        $badge = fn (int $n): ?int => $n ?: null;

        return [
            'acik' => Tab::make('Açık siparişler')
                ->badge($badge($count(OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::OnTheWay)))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [0, 1, 2, 3])
                    ->reorder()->orderByRaw('status = 0 desc')->orderBy('created_at')),
            'yeni' => Tab::make('Yeni')
                ->badge($badge($count(OrderStatus::Pending)))
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Pending)),
            'mutfakta' => Tab::make('Mutfakta')
                ->badge($badge($count(OrderStatus::Confirmed, OrderStatus::Preparing)))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [1, 2])),
            'yolda' => Tab::make('Yolda')
                ->badge($badge($count(OrderStatus::OnTheWay)))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::OnTheWay)),
            'teslim' => Tab::make('Teslim edildi')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Delivered)),
            'iptal' => Tab::make('İptal')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Cancelled)),
            'tumu' => Tab::make('Tümü'),
        ];
    }
}
