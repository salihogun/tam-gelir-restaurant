<?php

namespace App\Services\Couriers;

use App\Enums\CourierType;
use App\Enums\OrderStatus;
use App\Models\Courier;
use App\Models\Order;
use App\Models\RestaurantOrderSetting;
use InvalidArgumentException;

/**
 * Kurye otomatik atama ("Sipariş ayarları" → Kuryeyi otomatik ata).
 * Onaylanan siparişi restoranın çevrimiçi kuryelerinden en az aktif teslimatı olana verir;
 * eşitlikte en uzun süredir iş almayan seçilir. Çevrimiçi kurye yoksa sipariş bekler ve
 * bir kurye mesaiye başladığında ya da panel bildirimi döndüğünde (sweep) atanır.
 *
 * Dış kurye (external_courier_fallback) henüz yok: ayar görünür ama kapalıdır.
 * Panel/kurye bağlamından bağımsız çalışsın diye tüm sorgular restoran kapsamını kaldırır.
 */
class CourierAutoAssign
{
    private const ACTIVE = [1, 2, 3];

    public static function enabledFor(int $restaurantId): bool
    {
        return RestaurantOrderSetting::forRestaurant($restaurantId)->auto_assign_courier;
    }

    public static function pick(int $restaurantId): ?Courier
    {
        return Courier::query()->withoutGlobalScope('current_restaurant')
            ->with('user')
            ->where('restaurant_id', $restaurantId)
            ->where('courier_type', CourierType::Restaurant->value)
            ->where('is_active', true)
            ->where('status', 'active')
            ->withCount(['orders as active_count' => fn ($q) => $q->withoutGlobalScope('current_restaurant')->whereIn('status', self::ACTIVE)])
            ->withMax(['orders as last_assigned_at' => fn ($q) => $q->withoutGlobalScope('current_restaurant')], 'courier_assigned_at')
            ->orderBy('active_count')
            ->orderByRaw('last_assigned_at IS NOT NULL, last_assigned_at')
            ->first();
    }

    /** Tek siparişe atar; atandıysa true. */
    public static function assign(Order $order): bool
    {
        if ($order->courier_id || ! in_array($order->status, [OrderStatus::Confirmed, OrderStatus::Preparing], true)) {
            return false;
        }

        $courier = self::pick($order->restaurant_id);
        if (! $courier) {
            return false;
        }

        try {
            $order->assignCourier($courier, 'Otomatik atandı: '.$courier->fullName());
        } catch (InvalidArgumentException) {
            return false;
        }

        return true;
    }

    /** Onaylanıp kuryesi olmayan siparişleri (eskiden yeniye) atar. Atanan sayısını döndürür. */
    public static function sweep(int $restaurantId): int
    {
        if (! self::enabledFor($restaurantId)) {
            return 0;
        }

        $assigned = 0;
        $orders = Order::query()->withoutGlobalScope('current_restaurant')
            ->where('restaurant_id', $restaurantId)
            ->whereNull('courier_id')
            ->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Preparing])
            ->orderBy('created_at')
            ->limit(20)
            ->get();

        foreach ($orders as $order) {
            if (! self::assign($order)) {
                break; // çevrimiçi kurye kalmadı
            }
            $assigned++;
        }

        return $assigned;
    }
}
