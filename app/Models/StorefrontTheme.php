<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Online sipariş sayfası teması. restaurant_id doluysa yalnızca o restorana özel tasarımdır.
 */
class StorefrontTheme extends Model
{
    public const LAYOUTS = ['list', 'grid', 'menu'];

    protected $fillable = ['key', 'name', 'description', 'view', 'layout', 'default_accent', 'preview', 'restaurant_id', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['preview' => 'array', 'is_active' => 'boolean'];
    }

    /** Restoranın seçebileceği temalar: herkese açık olanlar + kendisine (ya da işletmesinin şubelerine) özel olanlar. */
    public function scopeAvailableFor(Builder $query, int $restaurantId): Builder
    {
        return $query->where('is_active', true)
            // Özel tasarım, aynı işletmenin (aynı sahibin) tüm şubelerinde kullanılabilir.
            ->where(fn (Builder $q) => $q->whereNull('restaurant_id')->orWhereIn('restaurant_id', Restaurant::query()->select('id')
                ->where('user_id', Restaurant::query()->select('user_id')->where('id', $restaurantId)->limit(1))))
            ->orderByRaw('restaurant_id is null')->orderBy('sort_order');
    }

    public function isExclusive(): bool
    {
        return $this->restaurant_id !== null;
    }

    /** Blade görünüm adı; yalnızca güvenli karakterler (veritabanındaki değer doğrudan görünüm yoluna gider). */
    public function viewName(): string
    {
        $view = preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)?$/', (string) $this->view) ? $this->view : 'standard';

        return 'customer.storefront.themes.'.$view;
    }
}
