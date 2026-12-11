<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Pages\TableOrders;
use App\Models\Order;
use App\Models\TableOrder;
use App\Models\RestaurantOrderSetting;
use App\Services\Couriers\CourierAutoAssign;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Panel sayfalarının 15 sn'de bir sorduğu bildirim özeti: yeni gelen siparişler (zil için)
 * ve onay bekleyen siparişler (süre aşımı uyarısı için). Müşteri bilgisi döndürmez.
 */
class OrderAlertsController
{
    /**
     * Yazıcı cihazı fişi basmadan önce siparişi "üstlenir". Aynı anda iki cihaz denerse yalnızca biri basar.
     */
    public function claim(Order $order): JsonResponse
    {
        abort_unless(Auth::user()->hasPermission('orders'), 403);

        $claimed = Order::query()->whereKey($order->getKey())->whereNull('receipt_printed_at')
            ->update(['receipt_printed_at' => now()]);

        return response()->json(['ok' => $claimed === 1]);
    }

    public function __invoke(): JsonResponse
    {
        $user = Auth::user();
        $settings = RestaurantOrderSetting::forRestaurant((int) $user->currentRestaurant()->id);
        $canOrders = $user->hasPermission('orders');

        // Sipariş yetkisi olmayan personel (ör. yalnız raporlar) uyarı almaz; mutfak personeli yalnız yeni sipariş sesini alır.
        if (! $canOrders && ! $user->hasPermission('kitchen')) {
            return response()->json(['print' => [], 'copies' => 1, 'sound' => false, 'alert_minutes' => 0, 'recent' => [], 'pending' => []]);
        }

        // Kuryesi bekleyen onaylı siparişleri çevrimiçi kuryelere dağıt (ayar açıksa).
        CourierAutoAssign::sweep((int) $settings->restaurant_id);

        $recent = Order::query()
            ->where('created_at', '>=', now()->subMinutes(30))
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Preparing])
            ->pluck('unique_code');

        $pending = ! $canOrders ? collect() : Order::query()
            ->where('status', OrderStatus::Pending)
            ->orderBy('created_at')
            ->get(['id', 'unique_code', 'order_number', 'created_at'])
            ->map(fn (Order $o): array => [
                'code' => $o->unique_code,
                'number' => $o->order_number,
                'minutes' => (int) $o->created_at->diffInMinutes(now()),
                'url' => OrderResource::getUrl('view', ['record' => $o]),
            ]);

        // Otomatik yazdırma kuyruğu: henüz basılmamış, son 2 saatte gelmiş siparişler.
        $print = [];
        if ($canOrders && $settings->auto_print !== 'off') {
            $print = Order::query()
                ->whereNull('receipt_printed_at')
                ->where('created_at', '>=', now()->subHours(2))
                ->whereIn('status', $settings->auto_print === 'new' ? [0, 1, 2] : [1, 2])
                ->orderBy('created_at')
                ->get(['id', 'unique_code', 'order_number'])
                ->map(fn (Order $o): array => [
                    'number' => $o->order_number,
                    'claim' => route('filament.restoran.orders.print-claim', ['order' => $o]),
                    'url' => route('filament.restoran.orders.receipt', ['order' => $o]),
                ])->values();
        }

        // Masa siparişleri: yeni gelen zil çalar, onaylanmayan uyarı bandına düşer.
        $tableNew = TableOrder::query()->where('status', TableOrder::NEW)->orderBy('created_at')->get(['token', 'number', 'table_name', 'created_at']);
        $recent = collect($recent)->concat($tableNew->map(fn (TableOrder $o): string => 'T-'.$o->token))->values();
        if ($canOrders) {
            $pending = collect($pending)->concat($tableNew->map(fn (TableOrder $o): array => [
                'code' => 'T-'.$o->token,
                'number' => $o->number.' ('.$o->table_name.')',
                'minutes' => (int) $o->created_at->diffInMinutes(now()),
                'url' => TableOrders::getUrl(),
            ]))->sortByDesc('minutes')->values();
        }

        return response()->json([
            'print' => $print,
            'copies' => max(1, min(3, $settings->receipt_copies)),
            'sound' => $settings->sound_enabled,
            'alert_minutes' => $settings->unaccepted_alert_minutes,
            'recent' => $recent,
            'pending' => $pending,
        ]);
    }
}
