<?php

namespace App\Filament\Pages;

use App\Models\RestaurantOrderSetting;
use App\Models\TableOrder;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Masa siparişleri panosu: Yeni → Hazırlanıyor → Hazır → Servis edildi. 10 sn'de bir yenilenir.
 * Müşteri masadaki QR'dan sipariş verir; durum değişikliklerini kendi telefonunda görür.
 */
class TableOrders extends Page
{
    protected static ?string $slug = 'masa-siparisleri';

    protected static ?string $title = 'Masa siparişleri';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Masa menüsü (QR)';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.table-orders';

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->hasPermission('orders');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = TableOrder::query()->where('status', TableOrder::NEW)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function getSubheading(): ?string
    {
        $on = RestaurantOrderSetting::forRestaurant((int) Auth::user()->currentRestaurant()->id)->table_ordering_enabled;

        return $on ? 'Masadan sipariş açık. Yeni siparişler zil ile gelir.' : 'Masadan sipariş kapalı. Açmak için: Masa menüsü > Ürünler ve fiyatlar > Menü ayarları.';
    }

    public function getViewData(): array
    {
        $open = TableOrder::query()->whereIn('status', TableOrder::OPEN)->with('items')->orderBy('created_at')->get();

        return [
            'columns' => [
                TableOrder::NEW => ['label' => 'Yeni', 'orders' => $open->where('status', TableOrder::NEW)],
                TableOrder::PREPARING => ['label' => 'Hazırlanıyor', 'orders' => $open->where('status', TableOrder::PREPARING)],
                TableOrder::READY => ['label' => 'Hazır · servis bekliyor', 'orders' => $open->where('status', TableOrder::READY)],
            ],
            'closed' => TableOrder::query()->whereIn('status', [TableOrder::SERVED, TableOrder::CANCELLED])
                ->where('created_at', '>=', now()->startOfDay())->with('items')->latest('updated_at')->limit(30)->get(),
            'byTable' => $this->openByTable($open),
        ];
    }

    /** Masa bazında açık tutar (hesap için). */
    private function openByTable(Collection $open): Collection
    {
        $today = TableOrder::query()->where('status', TableOrder::SERVED)->where('created_at', '>=', now()->startOfDay())->get();

        return $open->concat($today)->groupBy('table_name')
            ->map(fn (Collection $orders, string $name) => ['name' => $name, 'count' => $orders->count(), 'total' => (float) $orders->sum('total')])
            ->sortBy('name', SORT_NATURAL)->values();
    }

    private function find(string $token): TableOrder
    {
        return TableOrder::query()->where('token', $token)->firstOrFail();
    }

    public function accept(string $token): void
    {
        $o = $this->find($token);
        if ($o->status === TableOrder::NEW) {
            $o->update(['status' => TableOrder::PREPARING, 'accepted_at' => now()]);
        }
    }

    public function ready(string $token): void
    {
        $o = $this->find($token);
        if (in_array($o->status, [TableOrder::NEW, TableOrder::PREPARING], true)) {
            $o->update(['status' => TableOrder::READY, 'ready_at' => now(), 'accepted_at' => $o->accepted_at ?? now()]);
        }
    }

    public function served(string $token): void
    {
        $o = $this->find($token);
        if (in_array($o->status, TableOrder::OPEN, true)) {
            $o->update(['status' => TableOrder::SERVED, 'served_at' => now()]);
        }
    }

    public function back(string $token): void
    {
        $o = $this->find($token);
        $prev = [TableOrder::PREPARING => TableOrder::NEW, TableOrder::READY => TableOrder::PREPARING, TableOrder::SERVED => TableOrder::READY];
        if (isset($prev[$o->status])) {
            $o->update(['status' => $prev[$o->status]]);
        }
    }

    public function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label('İptal')
            ->color('danger')
            ->link()
            ->modalHeading(fn (array $arguments): string => 'Sipariş iptal edilsin mi?')
            ->modalDescription('Müşteri telefonunda iptal nedenini görür.')
            ->modalSubmitActionLabel('İptal et')
            ->modalCancelActionLabel('Vazgeç')
            ->schema([
                Select::make('reason')->label('Neden')->required()->default('Ürün kalmadı')->options([
                    'Ürün kalmadı' => 'Ürün kalmadı',
                    'Mutfak kapandı' => 'Mutfak kapandı',
                    'Masada kimse yok / yanlış masa' => 'Masada kimse yok / yanlış masa',
                    'Müşteri vazgeçti' => 'Müşteri vazgeçti',
                    'Tekrarlanan sipariş' => 'Tekrarlanan sipariş',
                ]),
            ])
            ->action(function (array $arguments, array $data): void {
                $o = $this->find((string) ($arguments['token'] ?? ''));
                if (in_array($o->status, TableOrder::OPEN, true)) {
                    $o->update(['status' => TableOrder::CANCELLED, 'cancelled_at' => now(), 'cancel_reason' => $data['reason']]);
                    Notification::make()->title('Sipariş iptal edildi')->success()->send();
                }
            });
    }
}
