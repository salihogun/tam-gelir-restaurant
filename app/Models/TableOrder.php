<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Masadan verilen sipariş. Teslimat siparişlerinden ayrıdır: adres/kurye/online ödeme yok, hesap masada ödenir.
 * Durumlar: 0 yeni, 1 hazırlanıyor, 2 hazır, 3 servis edildi, 4 iptal.
 */
class TableOrder extends Model
{
    use BelongsToCurrentRestaurant;

    public const NEW = 0;

    public const PREPARING = 1;

    public const READY = 2;

    public const SERVED = 3;

    public const CANCELLED = 4;

    public const OPEN = [self::NEW, self::PREPARING, self::READY];

    public const LABELS = [
        self::NEW => 'Onay bekliyor',
        self::PREPARING => 'Hazırlanıyor',
        self::READY => 'Hazır, masana geliyor',
        self::SERVED => 'Servis edildi',
        self::CANCELLED => 'İptal edildi',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'total' => 'decimal:2',
            'accepted_at' => 'datetime',
            'kitchen_started_at' => 'datetime',
            'ready_at' => 'datetime',
            'served_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(TableOrderItem::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id');
    }

    /** Mutfak ekranı için seçimler gruplu: ['Boyut' => ['Büyük'], 'Ekstra' => ['Peynir', 'Mantar']] */
    public static function groupedOptions(TableOrderItem $item): array
    {
        $groups = [];
        foreach ($item->options ?? [] as $o) {
            $groups[$o['group'] ?? 'Seçim'][] = $o['name'];
        }

        return $groups;
    }

    public function statusLabel(): string
    {
        return self::LABELS[$this->status] ?? '';
    }
}
