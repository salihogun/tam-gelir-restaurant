<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/**
 * Satış raporları: seçilen dönemde ciro, sipariş, ortalama sepet, iptal; önceki dönemle karşılaştırma;
 * gün/saat dağılımı, ödeme yöntemleri ve en çok satan ürünler. Ciro = iptal edilmeyen siparişlerin toplamı.
 */
class SalesReports extends Page
{
    protected static ?string $slug = 'raporlar';

    protected static ?string $title = 'Satış raporları';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.sales-reports';

    public const PERIODS = ['bugun' => 'Bugün', 'dun' => 'Dün', '7gun' => 'Son 7 gün', '30gun' => 'Son 30 gün', 'buay' => 'Bu ay', 'gecenay' => 'Geçen ay'];

    #[Url(as: 'donem')]
    public string $period = '7gun';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('reports');
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} [başlangıç, bitiş) */
    private function range(): array
    {
        $now = CarbonImmutable::now();

        return match ($this->period) {
            'bugun' => [$now->startOfDay(), $now->addDay()->startOfDay()],
            'dun' => [$now->subDay()->startOfDay(), $now->startOfDay()],
            '30gun' => [$now->subDays(29)->startOfDay(), $now->addDay()->startOfDay()],
            'buay' => [$now->startOfMonth(), $now->addMonth()->startOfMonth()],
            'gecenay' => [$now->subMonthNoOverflow()->startOfMonth(), $now->startOfMonth()],
            default => [$now->subDays(6)->startOfDay(), $now->addDay()->startOfDay()],
        };
    }

    private function totals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $row = Order::query()->whereBetween('created_at', [$from, $to->subSecond()])
            ->selectRaw('COUNT(*) as all_count,
                SUM(CASE WHEN status <> 5 THEN 1 ELSE 0 END) as orders,
                SUM(CASE WHEN status <> 5 THEN total_price ELSE 0 END) as revenue,
                SUM(CASE WHEN status <> 5 THEN tip_amount ELSE 0 END) as tips,
                SUM(CASE WHEN status = 5 THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 5 THEN total_price ELSE 0 END) as cancelled_amount,
                COUNT(DISTINCT CASE WHEN status <> 5 THEN user_id END) as customers')
            ->first();

        $orders = (int) $row->orders;

        return [
            'orders' => $orders,
            'revenue' => (float) $row->revenue,
            'avg' => $orders ? (float) $row->revenue / $orders : 0.0,
            'tips' => (float) $row->tips,
            'cancelled' => (int) $row->cancelled,
            'cancelled_amount' => (float) $row->cancelled_amount,
            'cancel_rate' => $row->all_count ? round($row->cancelled / $row->all_count * 100, 1) : 0.0,
            'customers' => (int) $row->customers,
        ];
    }

    protected function getViewData(): array
    {
        [$from, $to] = $this->range();
        $length = $from->diffInSeconds($to);
        $current = $this->totals($from, $to);
        $previous = $this->totals($from->subSeconds($length), $from);

        $valid = fn () => Order::query()->whereBetween('created_at', [$from, $to->subSecond()])->where('status', '!=', OrderStatus::Cancelled);

        // Tek günse saatlik, değilse günlük dağılım
        $singleDay = $length <= 86400;
        if ($singleDay) {
            $raw = $valid()->selectRaw('HOUR(created_at) as k, COUNT(*) as c, SUM(total_price) as t')->groupBy('k')->get()->keyBy('k');
            $series = collect(range(0, 23))->map(fn ($h) => ['label' => sprintf('%02d', $h), 'count' => (int) ($raw[$h]->c ?? 0), 'total' => (float) ($raw[$h]->t ?? 0)]);
        } else {
            $raw = $valid()->selectRaw('DATE(created_at) as k, COUNT(*) as c, SUM(total_price) as t')->groupBy('k')->get()->keyBy('k');
            $series = collect();
            for ($d = $from; $d < $to; $d = $d->addDay()) {
                $k = $d->toDateString();
                $series->push(['label' => $d->format('d.m'), 'count' => (int) ($raw[$k]->c ?? 0), 'total' => (float) ($raw[$k]->t ?? 0)]);
            }
        }

        $hours = $valid()->selectRaw('HOUR(created_at) as h, COUNT(*) as c')->groupBy('h')->pluck('c', 'h');

        $payments = $valid()->selectRaw('payment_method as name, COUNT(*) as c, SUM(total_price) as t')
            ->groupBy('payment_method')->orderByDesc('t')->get();

        $products = DB::table('order_items')
            ->whereIn('order_id', $valid()->select('id'))
            ->selectRaw('menu_name, SUM(quantity) as qty, SUM(subtotal) as total')
            ->groupBy('menu_name')->orderByDesc('qty')->limit(10)->get();

        return [
            'periods' => self::PERIODS,
            'from' => $from,
            'to' => $to->subSecond(),
            'current' => $current,
            'change' => fn (string $key): ?float => $previous[$key] ? round(($current[$key] - $previous[$key]) / $previous[$key] * 100, 1) : null,
            'series' => $series,
            'seriesMax' => max(1, $series->max('total')),
            'singleDay' => $singleDay,
            'hours' => collect(range(0, 23))->mapWithKeys(fn ($h) => [$h => (int) ($hours[$h] ?? 0)]),
            'payments' => $payments,
            'products' => $products,
        ];
    }
}
