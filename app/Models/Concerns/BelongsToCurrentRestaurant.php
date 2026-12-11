<?php

namespace App\Models\Concerns;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Restoran paneli kayıtları: giriş yapan restoran yalnızca kendi kayıtlarını görür,
 * yeni kayıtların restaurant_id alanı otomatik doldurulur.
 */
trait BelongsToCurrentRestaurant
{
    public static function bootBelongsToCurrentRestaurant(): void
    {
        static::addGlobalScope('current_restaurant', function (Builder $query): void {
            $restaurantId = static::currentRestaurantId();

            // Panel dışı (konsol vb.) kullanımlarda filtre uygulanmaz.
            if (Auth::check()) {
                $query->where($query->qualifyColumn('restaurant_id'), $restaurantId ?? 0);
            }
        });

        static::creating(function ($model): void {
            if (! $model->restaurant_id && ($restaurantId = static::currentRestaurantId())) {
                $model->restaurant_id = $restaurantId;
            }
        });
    }

    public static function currentRestaurantId(): ?int
    {
        $user = Auth::user();

        return method_exists($user, 'currentRestaurant') ? $user->currentRestaurant()?->id : null;
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
