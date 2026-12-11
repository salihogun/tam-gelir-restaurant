<?php

namespace App\Models;

use App\Enums\CourierType;
use App\Enums\OrderStatus;
use App\Enums\VehicleType;
use App\Models\Concerns\BelongsToCurrentRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kurye. Restoran panelinde restoran yalnızca kendi kuryelerini görür (BelongsToCurrentRestaurant).
 * status: kuryenin kendi açıp kapattığı mesai durumu (active = çevrimiçi, offline = çevrimdışı).
 * earnings_enabled: restoranın açıp kapattığı hak ediş takibi; teslimde siparişe kopyalanır.
 */
class Courier extends Model
{
    use BelongsToCurrentRestaurant;

    protected $fillable = ['vehicle_type', 'is_active', 'earnings_enabled', 'status'];

    protected function casts(): array
    {
        return [
            'courier_type' => CourierType::class,
            'vehicle_type' => VehicleType::class,
            'is_active' => 'boolean',
            'earnings_enabled' => 'boolean',
            'last_status_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Kuryeye atanmış siparişler (restoran kapsamı dışında; kurye paneli kendi kapsamını uygular). */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function fullName(): string
    {
        return trim(($this->user?->name ?? '').' '.($this->user?->surname ?? ''));
    }

    public function isOnline(): bool
    {
        return $this->status === 'active';
    }

    public function activeDeliveriesCount(): int
    {
        return $this->orders()->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::OnTheWay])->count();
    }

    /** Liste ve seçim kutusunda gösterilen durum: Teslimatta / Çevrimiçi / Çevrimdışı / Pasif. */
    public function availabilityLabel(?int $active = null): string
    {
        $active ??= $this->activeDeliveriesCount();

        return match (true) {
            ! $this->is_active => 'Pasif',
            $active > 0 => "Teslimatta ({$active})",
            $this->isOnline() => 'Çevrimiçi',
            default => 'Çevrimdışı',
        };
    }
}
