<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use Illuminate\Database\Eloquent\Model;

/**
 * Mağaza açılış onayı için restorandan istenen ek bilgiler (başvuru onayından sonra, yayından önce).
 * Fotoğraflar "opening" diskinde gizli tutulur; sitede yayımlanmaz, yalnızca TamGelir ekibi görür.
 */
class RestaurantOpeningReview extends Model
{
    use BelongsToCurrentRestaurant;

    public const STATUSES = [
        'waiting_info' => 'Bilgi bekleniyor',
        'submitted' => 'İncelemede',
        'changes_requested' => 'Düzeltme istendi',
        'approved' => 'Mağaza açılışı onaylandı',
    ];

    /** Fotoğraf türleri: etiket, en az, en fazla. */
    public const PHOTO_KINDS = [
        'sign' => ['Tabela fotoğrafı', 1, 2],
        'exterior' => ['Dış mekân fotoğrafları', 1, 4],
        'interior' => ['İç mekân fotoğrafları', 1, 6],
        'kitchen' => ['Mutfak fotoğrafları', 1, 6],
    ];

    protected $fillable = ['table_count', 'staff_count', 'uses_own_couriers', 'motor_courier_count', 'photos'];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'uses_own_couriers' => 'boolean',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public static function forCurrent(): ?self
    {
        return static::query()->first();
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['waiting_info', 'changes_requested'], true);
    }
}
