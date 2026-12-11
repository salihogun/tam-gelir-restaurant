<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Contracts\View\View;

/**
 * Termal yazıcı (80/58 mm) için sipariş fişi.
 * Sipariş, BelongsToCurrentRestaurant kapsamıyla bulunur; başka restoranın siparişi 404 olur.
 */
class OrderReceiptController extends Controller
{
    public function __invoke(Order $order): View
    {
        abort_unless(auth()->user()->hasPermission('orders'), 403);

        $order->load(['items', 'restaurant']);

        // Elle basılan fiş de "basıldı" sayılır; otomatik yazdırma aynı fişi tekrar basmaz.
        if ($order->receipt_printed_at === null) {
            Order::query()->whereKey($order->getKey())->update(['receipt_printed_at' => now()]);
        }

        return view('receipts.order', [
            'order' => $order,
            'paperWidth' => config('services.receipt.paper_width', '80mm'),
        ]);
    }
}
