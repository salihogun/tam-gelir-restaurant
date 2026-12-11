<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Menüdeki ürün.
 */
class MenuTitleItem extends Model
{
    use BelongsToCurrentRestaurant, HasUniqueSlug;

    protected $fillable = [
        'menu_title_id', 'category_id', 'sort_order', 'name', 'description', 'tax_rate',
        'price', 'discount_price', 'image', 'is_active', 'is_available', 'is_popular',
    ];

    protected $attributes = [
        'sort_order' => 0,
        'is_active' => true,
        'is_available' => true,
        'is_popular' => false,
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'is_active' => 'boolean',
            'is_available' => 'boolean',
            'is_popular' => 'boolean',
        ];
    }

    protected static function slugCodeLength(): int
    {
        return 8;
    }

    public function menuTitle(): BelongsTo
    {
        return $this->belongsTo(MenuTitle::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function optionTitles(): HasMany
    {
        return $this->hasMany(MenuOptionTitle::class);
    }

    /**
     * Siparişe ya da bir müşterinin sepetine girmiş ürünlerin id'leri.
     * Bu ürünler silinemez (order_items / cart_items -> menus yabancı anahtarı); yalnızca gizlenir.
     *
     * @param  iterable<int>  $ids
     * @return list<int>
     */
    public static function idsWithHistory(iterable $ids): array
    {
        $ids = collect($ids)->map(fn ($id) => (int) $id)->all();
        if ($ids === []) {
            return [];
        }

        return DB::table('menus')
            ->whereIn('menu_title_item_id', $ids)
            ->where(fn ($q) => $q
                ->whereExists(fn ($e) => $e->from('order_items')->whereColumn('order_items.menu_id', 'menus.id'))
                ->orWhereExists(fn ($e) => $e->from('cart_items')->whereColumn('cart_items.menu_id', 'menus.id')))
            ->distinct()
            ->pluck('menu_title_item_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function hasHistory(): bool
    {
        return self::idsWithHistory([$this->getKey()]) !== [];
    }
}
