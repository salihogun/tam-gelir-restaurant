<?php

namespace App\Http\Controllers;

use App\Models\RestaurantOrderSetting;
use App\Models\RestaurantTable;
use App\Services\Restaurants\RestaurantQr;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Yazdırılabilir QR kartları: online sipariş, genel masa menüsü ya da her masaya özel kart. */
class TableCardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('settings') || $user->hasPermission('menu'), 403);
        $restaurant = $user->currentRestaurant();
        $ordering = RestaurantOrderSetting::forRestaurant($restaurant->id)->table_ordering_enabled;

        $cards = [];
        if ($request->filled('masa')) {
            $codes = $request->query('masa') === 'hepsi' ? null : explode(',', (string) $request->query('masa'));
            $tables = RestaurantTable::query()
                ->when($codes, fn ($q) => $q->whereIn('code', array_slice($codes, 0, 200)))
                ->where('is_active', true)
                ->orderBy('sort_order')->orderBy('id')->get();
            abort_if($tables->isEmpty(), 404);

            foreach ($tables as $table) {
                $cards[] = [
                    'kind' => 'table',
                    'table' => $table->name,
                    'ordering' => $ordering,
                    'url' => RestaurantQr::url($restaurant, 'table', $table->code),
                    'svg' => RestaurantQr::svg($restaurant, 'table', $table->code),
                ];
            }
        } else {
            $kind = $request->query('tur') === 'masa' ? 'table' : 'order';
            $cards[] = [
                'kind' => $kind,
                'table' => null,
                'ordering' => false,
                'url' => RestaurantQr::url($restaurant, $kind),
                'svg' => RestaurantQr::svg($restaurant, $kind),
            ];
        }

        return view('receipts.table-card', ['restaurant' => $restaurant, 'cards' => $cards]);
    }
}
