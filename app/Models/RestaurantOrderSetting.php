<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Restoranın sipariş kabul ayarları. Satır yoksa varsayılanlar kullanılır (manuel onay).
 * "Açık sipariş": yeni + onaylanmış + hazırlanan (mutfaktan henüz çıkmamış) siparişler.
 */
class RestaurantOrderSetting extends Model
{
    public const OPEN_STATUSES = [0, 1, 2];

    protected $fillable = [
        'accept_mode', 'auto_prep_minutes', 'sound_enabled', 'unaccepted_alert_minutes',
        'pause_auto_when_busy', 'busy_threshold', 'max_concurrent_orders', 'auto_print', 'receipt_copies', 'auto_assign_courier', 'external_courier_fallback',
        'table_menu_enabled', 'table_menu_note', 'table_menu_show_order_link', 'table_ordering_enabled',
    ];

    protected $attributes = [
        'accept_mode' => 'manual',
        'auto_prep_minutes' => 30,
        'sound_enabled' => true,
        'unaccepted_alert_minutes' => 3,
        'pause_auto_when_busy' => true,
        'busy_threshold' => 6,
        'max_concurrent_orders' => null,
        'auto_print' => 'off',
        'receipt_copies' => 1,
        'auto_assign_courier' => false,
        'external_courier_fallback' => false,
        'table_menu_enabled' => false,
        'table_menu_note' => null,
        'table_menu_show_order_link' => true,
        'table_ordering_enabled' => false,
    ];

    protected function casts(): array
    {
        return [
            'auto_prep_minutes' => 'integer',
            'sound_enabled' => 'boolean',
            'unaccepted_alert_minutes' => 'integer',
            'pause_auto_when_busy' => 'boolean',
            'busy_threshold' => 'integer',
            'max_concurrent_orders' => 'integer',
            'receipt_copies' => 'integer',
            'auto_assign_courier' => 'boolean',
            'external_courier_fallback' => 'boolean',
            'table_menu_enabled' => 'boolean',
            'table_menu_show_order_link' => 'boolean',
            'table_ordering_enabled' => 'boolean',
        ];
    }

    public static function forRestaurant(int $restaurantId): self
    {
        return static::query()->where('restaurant_id', $restaurantId)->first()
            ?? (new static)->forceFill(['restaurant_id' => $restaurantId]);
    }

    public function isAuto(): bool
    {
        return $this->accept_mode === 'auto';
    }

    /** Otomatik kabul şu an çalışır mı? (yoğunlukta durur) */
    public function autoAcceptsNow(int $openOrders): bool
    {
        if (! $this->isAuto()) {
            return false;
        }

        return ! ($this->pause_auto_when_busy && $this->busy_threshold > 0 && $openOrders >= $this->busy_threshold);
    }

    /** Eş zamanlı sipariş sınırı doldu mu? Dolunca yeni sipariş alınmaz. */
    public function isFull(int $openOrders): bool
    {
        return $this->max_concurrent_orders !== null && $this->max_concurrent_orders > 0 && $openOrders >= $this->max_concurrent_orders;
    }
}
