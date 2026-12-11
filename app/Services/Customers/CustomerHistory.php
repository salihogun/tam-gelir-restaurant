<?php

namespace App\Services\Customers;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Restoranın kendi müşterileri: yalnızca bu restorana verilmiş siparişlerden derlenir.
 * Telefon / e-posta gösterilmez. Adreslerde kullanıcı id'si yerine restorana özel bir kod kullanılır.
 * Order sorguları BelongsToCurrentRestaurant ile restorana sınırlıdır.
 */
class CustomerHistory
{
    public static function key(int $restaurantId, int $userId): string
    {
        return substr(hash_hmac('sha256', "customer:{$restaurantId}:{$userId}", (string) config('app.key')), 0, 12);
    }

    /** Adresteki koddan kullanıcıyı bulur (yalnızca bu restoranın müşterileri arasında). */
    public static function userIdFromKey(int $restaurantId, string $key): ?int
    {
        return Order::query()->distinct()->pluck('user_id')
            ->first(fn ($id) => $id && hash_equals(self::key($restaurantId, (int) $id), $key));
    }

    /** Müşteri listesi sorgusu (gruplanmış). */
    public static function listQuery(?string $search, string $sort): Builder
    {
        $q = Order::query()
            ->whereNotNull('user_id')
            ->selectRaw('user_id, MAX(user_full_name) as name, COUNT(*) as orders_count,
                SUM(CASE WHEN status <> ? THEN total_price ELSE 0 END) as spent,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cancelled_count,
                MIN(created_at) as first_at, MAX(created_at) as last_at', [OrderStatus::Cancelled->value, OrderStatus::Cancelled->value])
            ->groupBy('user_id');

        if ($search = trim((string) $search)) {
            $q->having('name', 'like', '%'.addcslashes($search, '%_').'%');
        }

        return match ($sort) {
            'harcama' => $q->orderByDesc('spent'),
            'siparis' => $q->orderByDesc('orders_count'),
            default => $q->orderByDesc('last_at'),
        };
    }

    /**
     * Tek müşterinin bu restorandaki özeti.
     *
     * @return array{orders:int, completed:int, cancelled:int, spent:float, avg:float, first_at:?\Carbon\Carbon, last_at:?\Carbon\Carbon, segment:string}
     */
    public static function summary(int $userId, ?int $exceptOrderId = null): array
    {
        $orders = Order::query()->where('user_id', $userId)
            ->when($exceptOrderId, fn ($q) => $q->whereKeyNot($exceptOrderId))
            ->get(['id', 'status', 'total_price', 'created_at']);

        $valid = $orders->where('status', '!=', OrderStatus::Cancelled);
        $spent = (float) $valid->sum('total_price');

        return [
            'orders' => $orders->count(),
            'completed' => $orders->where('status', OrderStatus::Delivered)->count(),
            'cancelled' => $orders->where('status', OrderStatus::Cancelled)->count(),
            'spent' => $spent,
            'avg' => $valid->count() ? round($spent / $valid->count(), 2) : 0.0,
            'first_at' => $orders->min('created_at'),
            'last_at' => $orders->max('created_at'),
            'segment' => self::segment($valid->count()),
        ];
    }

    public static function segment(int $orders): string
    {
        return match (true) {
            $orders >= 10 => 'Sadık müşteri',
            $orders >= 3 => 'Düzenli müşteri',
            $orders >= 1 => 'Tekrar gelen',
            default => 'Yeni müşteri',
        };
    }

    /** En çok sipariş ettiği ürünler. */
    public static function favoriteProducts(int $userId, int $limit = 5): Collection
    {
        $orderIds = Order::query()->where('user_id', $userId)->where('status', '!=', OrderStatus::Cancelled)->pluck('id');

        return DB::table('order_items')
            ->whereIn('order_id', $orderIds)
            ->selectRaw('menu_name, SUM(quantity) as qty')
            ->groupBy('menu_name')
            ->orderByDesc('qty')
            ->limit($limit)
            ->get();
    }
}
