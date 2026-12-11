<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Ana projedeki (tam-gelir) delivery_settings tablosu: getirme ücreti, minimum sepet, bölgeler ve kademeler.
 * Hesap tam-gelir'deki App\Services\Shop\DeliveryQuote'ta yapılır; burada yalnızca restoran ayarlarını düzenler.
 */
class DeliverySetting extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return [
            'near_radius' => 'float',
            'far_radius' => 'float',
            'far_min_order_pct' => 'integer',
            'far_fee_pct' => 'integer',
            'is_internal_active' => 'boolean',
            'min_order_price' => 'float',
            'internal_base_fee' => 'float',
            'is_external_active' => 'boolean',
            'external_base_fee' => 'float',
            'tiers_enabled' => 'boolean',
            'tier_1_threshold' => 'float',
            'tier_1_pct' => 'integer',
            'tier_2_threshold' => 'float',
            'tier_2_pct' => 'integer',
            'tier_3_threshold' => 'float',
            'tier_3_pct' => 'integer',
            'tier_over_pct' => 'integer',
            'switch_to_external' => 'boolean',
        ];
    }

    /** Restoranın kaydı; yoksa varsayılanlarla (henüz kaydedilmemiş) yeni kayıt. */
    public static function forRestaurant(int $restaurantId): self
    {
        $row = static::query()->where('restaurant_id', $restaurantId)->first();
        if ($row) {
            return $row;
        }

        $row = new static;
        $row->restaurant_id = $restaurantId;
        $row->forceFill([
            'near_radius' => 4, 'far_radius' => 15, 'far_min_order_pct' => 0, 'far_fee_pct' => 0,
            'is_internal_active' => true, 'min_order_price' => 250, 'internal_base_fee' => 0,
            'is_external_active' => false, 'external_base_fee' => 0, 'switch_to_external' => false,
            'tiers_enabled' => false, 'tiers_apply_to' => 'both',
            'tier_1_threshold' => 250, 'tier_1_pct' => 100, 'tier_2_threshold' => 500, 'tier_2_pct' => 50,
            'tier_3_threshold' => null, 'tier_3_pct' => 25, 'tier_over_pct' => 0,
        ]);

        return $row;
    }
}
