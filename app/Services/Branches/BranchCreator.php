<?php

namespace App\Services\Branches;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Yeni şube açma: mevcut bir şubeden teslimat, ödeme, sipariş ve sayfa ayarlarını taşır;
 * istenirse menüyü ve çalışma saatlerini de kopyalar. Yeni şube "sipariş almıyor" durumunda açılır,
 * restoran hazır olunca Çalışma saatleri sayfasından açar.
 */
class BranchCreator
{
    public function __construct(private BranchMenuCopier $copier) {}

    /**
     * @param  array{title: string, city: int, district: int, address_detail: string, lat: float|string, lng: float|string}  $data
     */
    public function create(User $owner, Restaurant $source, array $data, bool $copyMenu, bool $copyHours, bool $copyTableMenu = false): Restaurant
    {
        if ($source->user_id !== $owner->id) {
            throw new \InvalidArgumentException('Kaynak şube bu hesaba ait değil.');
        }

        return DB::transaction(function () use ($owner, $source, $data, $copyMenu, $copyHours, $copyTableMenu): Restaurant {
            $branch = (new Restaurant)->forceFill([
                'user_id' => $owner->id,
                'title' => trim($data['title']),
                'image' => $source->image,
                'cuisine_id' => $source->cuisine_id,
                'delivery_time' => $source->delivery_time,
                'is_active' => true,
                'is_open' => false,
                'auto_hours' => false,
                'city' => (int) $data['city'],
                'district' => (int) $data['district'],
                'neighborhood' => (int) $data['district'] === (int) $source->district ? $source->neighborhood : 0,
                'address_detail' => trim($data['address_detail']),
                'lat' => (float) $data['lat'],
                'lng' => (float) $data['lng'],
            ]);
            $branch->save();

            $now = now();
            $copyRow = function (string $table) use ($source, $branch, $now): void {
                $row = DB::table($table)->where('restaurant_id', $source->id)->first();
                if ($row) {
                    DB::table($table)->insert(array_merge(Arr::except((array) $row, ['id']), ['restaurant_id' => $branch->id, 'created_at' => $now, 'updated_at' => $now]));
                }
            };
            $copyRow('delivery_settings');
            $copyRow('restaurant_order_settings');
            $copyRow('restaurant_storefronts');

            foreach (DB::table('payment_method_restaurant')->where('restaurant_id', $source->id)->get() as $pm) {
                DB::table('payment_method_restaurant')->insert([
                    'restaurant_id' => $branch->id, 'payment_method_id' => $pm->payment_method_id,
                    'surcharge_fee' => $pm->surcharge_fee, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            if ($copyHours) {
                $hours = DB::table('restaurant_hours')->where('restaurant_id', $source->id)->get()
                    ->map(fn ($h) => ['restaurant_id' => $branch->id, 'weekday' => $h->weekday, 'opens_at' => $h->opens_at, 'closes_at' => $h->closes_at, 'created_at' => $now, 'updated_at' => $now])->all();
                if ($hours) {
                    DB::table('restaurant_hours')->insert($hours);
                }
            }

            if ($copyMenu) {
                $this->copier->copyMenu($source, $branch);
            }
            if ($copyTableMenu) {
                $this->copier->copyTableMenu($source, $branch);
            }

            return $branch;
        });
    }
}
