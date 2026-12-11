<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Models\MenuTitle;
use App\Models\Order;
use App\Models\TableOrder;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Attributes\Url;

/**
 * Mutfak ekranı (KDS). Menüsüz, tam ekran; mutfaktaki dokunmatik ekrana yansıtılır.
 * Sütunlar: Bekliyor (onaylandı) → Hazırlanıyor → Hazır (kurye bekliyor). "Kuryeye verildi" ya da kurye
 * "paketi aldım" deyince sipariş ekrandan düşer ve arşive geçer.
 * Masa siparişleri (QR) de aynı sütunlarda, "Masa" etiketiyle görünür; "Servis edildi" deyince düşer.
 * İstasyon: menü bölümleri (Pizzalar, İçecekler…). Her ekran kendi bölümlerini seçer, adreste saklanır.
 */
class Kitchen extends Page
{
    protected static ?string $slug = 'mutfak';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('kitchen');
    }

    protected static ?string $title = 'Mutfak ekranı';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $layout = 'filament-panels::components.layout.base';

    protected string $view = 'filament.pages.kitchen';

    /** Seçili istasyonlar (menü bölümü kodları). Boşsa tüm ürünler. */
    #[Url(as: 'istasyon')]
    public array $stations = [];

    #[Url(as: 'gorunum')]
    public string $mode = 'aktif';

    /** Geç sayılma eşiği yoksa (tahmini saat verilmemişse) kaç dakikada kırmızıya döner. */
    private const LATE_WITHOUT_ETA = 25;

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'arsiv' ? 'arsiv' : 'aktif';
    }

    public function toggleStation(string $code): void
    {
        $this->stations = in_array($code, $this->stations, true)
            ? array_values(array_diff($this->stations, [$code]))
            : [...$this->stations, $code];
    }

    public function clearStations(): void
    {
        $this->stations = [];
    }

    /** @return Collection<int, MenuTitle> */
    public function sections(): Collection
    {
        return MenuTitle::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'title_name', 'slug_unique_code']);
    }

    // ------------------------------------------------------------------ dokunmatik işlemler

    public function start(string $code): void
    {
        $this->run($code, fn (Order $o) => $o->status === OrderStatus::Confirmed ? $o->moveTo(OrderStatus::Preparing) : throw new InvalidArgumentException('Sipariş zaten hazırlanıyor.'));
    }

    public function ready(string $code): void
    {
        $this->run($code, fn (Order $o) => $o->markReady());
    }

    public function undoReady(string $code): void
    {
        $this->run($code, fn (Order $o) => $o->undoReady());
    }

    public function handOver(string $code): void
    {
        $this->run($code, fn (Order $o) => $o->isReady() ? $o->moveTo(OrderStatus::OnTheWay, 'Mutfak kuryeye verdi') : throw new InvalidArgumentException('Önce "Hazır" olarak işaretleyin.'));
    }

    // ---- Masa siparişleri (QR'dan masaya). Kod: masa siparişinin token'ı.

    public function tStart(string $token): void
    {
        $this->runTable($token, function (TableOrder $o): void {
            if ($o->status !== TableOrder::PREPARING || $o->kitchen_started_at) {
                throw new InvalidArgumentException('Sipariş zaten hazırlanıyor.');
            }
            $o->update(['kitchen_started_at' => now()]);
        });
    }

    public function tReady(string $token): void
    {
        $this->runTable($token, function (TableOrder $o): void {
            if ($o->status !== TableOrder::PREPARING) {
                throw new InvalidArgumentException('Sipariş hazırlanıyor durumunda değil.');
            }
            $o->update(['status' => TableOrder::READY, 'ready_at' => now(), 'kitchen_started_at' => $o->kitchen_started_at ?? now()]);
        });
    }

    public function tUndoReady(string $token): void
    {
        $this->runTable($token, function (TableOrder $o): void {
            if ($o->status !== TableOrder::READY) {
                throw new InvalidArgumentException('Sipariş "Hazır" değil.');
            }
            $o->update(['status' => TableOrder::PREPARING, 'ready_at' => null]);
        });
    }

    public function tServed(string $token): void
    {
        $this->runTable($token, function (TableOrder $o): void {
            if ($o->status !== TableOrder::READY) {
                throw new InvalidArgumentException('Önce "Hazır" olarak işaretleyin.');
            }
            $o->update(['status' => TableOrder::SERVED, 'served_at' => now()]);
        });
    }

    private function runTable(string $token, callable $action): void
    {
        $order = TableOrder::query()->where('token', $token)->first();
        if (! $order) {
            return;
        }

        try {
            $action($order);
        } catch (InvalidArgumentException $e) {
            Notification::make()->warning()->title($e->getMessage())->send();
        }
    }

    private function run(string $code, callable $action): void
    {
        $order = Order::query()->where('unique_code', $code)->first();
        if (! $order) {
            return;
        }

        try {
            $action($order);
        } catch (InvalidArgumentException $e) {
            Notification::make()->warning()->title($e->getMessage())->send();
        }
    }

    // ------------------------------------------------------------------ ekran verisi

    protected function getViewData(): array
    {
        $sections = $this->sections();
        $selectedIds = $sections->whereIn('slug_unique_code', $this->stations)->pluck('id')->all();

        $orders = $this->mode === 'arsiv'
            ? Order::query()->with(['items', 'courier.user'])
                ->whereIn('status', [OrderStatus::OnTheWay, OrderStatus::Delivered])
                ->where('prepared_at', '>=', today())
                ->latest('shipped_at')->limit(40)->get()
            : Order::query()->with(['items', 'courier.user'])
                ->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Preparing])
                ->orderBy('created_at')->get();

        // Sipariş satırı → menü bölümü (istasyon)
        $menuSection = DB::table('menus')
            ->whereIn('id', $orders->flatMap->items->pluck('menu_id')->filter()->unique())
            ->pluck('menu_title_id', 'id');
        $sectionNames = $sections->pluck('title_name', 'id');

        $cards = $orders->map(function (Order $order) use ($menuSection, $sectionNames, $selectedIds): ?array {
            $items = $order->items->map(fn ($item) => [
                'item' => $item,
                'section_id' => $menuSection[$item->menu_id] ?? null,
                'section' => $sectionNames[$menuSection[$item->menu_id] ?? 0] ?? null,
            ]);
            $mine = $selectedIds ? $items->filter(fn ($row) => in_array($row['section_id'], $selectedIds, true)) : $items;
            if ($mine->isEmpty()) {
                return null;
            }

            return [
                'type' => 'delivery',
                'order' => $order,
                'items' => $mine->values(),
                'others' => $items->count() - $mine->count(),
                'column' => match (true) {
                    $order->status === OrderStatus::Confirmed => 'bekliyor',
                    $order->isReady() => 'hazir',
                    $order->status === OrderStatus::Preparing => 'hazirlaniyor',
                    default => 'arsiv',
                },
                'minutes' => (int) $order->created_at->diffInMinutes(now()),
                'urgency' => $this->urgency($order),
            ];
        })->filter()->values();

        // Aktif: en eski üstte. Arşiv: en son hazırlanan üstte.
        $cards = $cards->concat($this->tableCards($sections, $selectedIds));
        $cards = ($this->mode === 'arsiv'
            ? $cards->sortByDesc(fn (array $c) => ($c['order']->prepared_at ?? $c['order']->ready_at ?? $c['order']->created_at)->timestamp)
            : $cards->sortBy(fn (array $c) => $c['order']->created_at->timestamp))->values();

        return [
            'sections' => $sections,
            'cards' => $cards,
            'columns' => $cards->groupBy('column'),
            'tablePendingCount' => TableOrder::query()->where('status', TableOrder::NEW)->count(),
            'pendingCount' => Order::query()->where('status', OrderStatus::Pending)->count(),
            // Ses için: yeni gelen siparişleri tarayıcı bu kodlardan anlar.
            'alertCodes' => Order::query()->whereIn('status', [OrderStatus::Pending, OrderStatus::Confirmed])->pluck('unique_code')
                ->concat(TableOrder::query()->where(fn ($q) => $q->where('status', TableOrder::NEW)
                    ->orWhere(fn ($q) => $q->where('status', TableOrder::PREPARING)->whereNull('kitchen_started_at')))
                    ->pluck('token')->map(fn ($t) => 'T-'.$t))
                ->implode(','),
        ];
    }

    /**
     * Masa siparişi kartları. Onaylanan (hazırlanıyor) sipariş mutfak başlayana kadar "Bekliyor"da durur.
     * İstasyon: masa menüsü bölümü, aynı adlı teslimat menüsü bölümüne eşlenir; eşlenemeyen ürün her istasyonda görünür.
     *
     * @param  Collection<int, MenuTitle>  $sections
     */
    private function tableCards(Collection $sections, array $selectedIds): Collection
    {
        $orders = $this->mode === 'arsiv'
            ? TableOrder::query()->with('items')->where('status', TableOrder::SERVED)
                ->where('ready_at', '>=', today())->latest('served_at')->limit(40)->get()
            : TableOrder::query()->with('items')->whereIn('status', [TableOrder::PREPARING, TableOrder::READY])
                ->orderBy('created_at')->get();

        // Masa ürünü → masa menüsü bölüm adı → teslimat menüsü bölümü (istasyon)
        $sectionByItem = DB::table('table_menu_items')
            ->join('table_menu_sections', 'table_menu_sections.id', '=', 'table_menu_items.table_menu_section_id')
            ->whereIn('table_menu_items.id', $orders->flatMap->items->pluck('table_menu_item_id')->filter()->unique())
            ->pluck('table_menu_sections.name', 'table_menu_items.id');
        $stationByName = $sections->mapWithKeys(fn (MenuTitle $m) => [mb_strtolower(trim($m->title_name)) => $m]);

        return $orders->map(function (TableOrder $order) use ($sectionByItem, $stationByName, $selectedIds): ?array {
            $items = $order->items->map(function ($item) use ($sectionByItem, $stationByName) {
                $name = $sectionByItem[$item->table_menu_item_id] ?? null;
                $station = $name ? $stationByName->get(mb_strtolower(trim($name))) : null;

                return ['item' => $item, 'section_id' => $station?->id, 'section' => $station?->title_name ?? $name];
            });
            $mine = $selectedIds
                ? $items->filter(fn ($row) => $row['section_id'] === null || in_array($row['section_id'], $selectedIds, true))
                : $items;
            if ($mine->isEmpty()) {
                return null;
            }

            return [
                'type' => 'table',
                'order' => $order,
                'items' => $mine->values(),
                'others' => $items->count() - $mine->count(),
                'column' => match (true) {
                    $this->mode === 'arsiv' => 'arsiv',
                    $order->status === TableOrder::READY => 'hazir',
                    $order->kitchen_started_at !== null => 'hazirlaniyor',
                    default => 'bekliyor',
                },
                'minutes' => (int) $order->created_at->diffInMinutes(now()),
                'urgency' => $order->created_at->diffInMinutes(now()) >= self::LATE_WITHOUT_ETA ? 'late' : 'normal',
            ];
        })->filter()->values();
    }

    /** late: tahmini teslim geçti; soon: 10 dk kaldı; normal. */
    private function urgency(Order $order): string
    {
        if ($order->estimated_delivery_time) {
            $left = now()->diffInMinutes($order->estimated_delivery_time, false);

            return match (true) {
                $left < 0 => 'late',
                $left <= 10 => 'soon',
                default => 'normal',
            };
        }

        return $order->created_at->diffInMinutes(now()) >= self::LATE_WITHOUT_ETA ? 'late' : 'normal';
    }
}
