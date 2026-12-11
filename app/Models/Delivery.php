<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Kurye panelindeki sipariş: aynı orders tablosu, ama restoran kapsamı yerine
 * yalnızca giriş yapan kuryeye atanmış siparişler görünür. Başka kuryenin siparişi 404 olur.
 */
class Delivery extends Order
{
    protected $table = 'orders';

    public function newQuery(): Builder
    {
        $courierId = Auth::user()?->courier?->id;

        return parent::newQuery()
            ->withoutGlobalScope('current_restaurant')
            ->where($this->qualifyColumn('courier_id'), $courierId ?? 0);
    }

    public function getMorphClass(): string
    {
        return Order::class;
    }

    public function getForeignKey(): string
    {
        return 'order_id';
    }
}
