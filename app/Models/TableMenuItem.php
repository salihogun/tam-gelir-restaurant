<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Masa menüsü ürünü: adı, açıklaması, görseli ve restoranın salon fiyatı (teslimat fiyatından ayrı).
 * Fiyat boşsa menüde fiyat yerine price_note (ör. "Günlük fiyat") görünür.
 */
class TableMenuItem extends Model
{
    use BelongsToCurrentRestaurant;

    public const BADGES = [
        'new' => 'Yeni',
        'popular' => 'Çok sevilen',
        'chef' => 'Şefin önerisi',
        'spicy' => 'Acılı',
        'vegetarian' => 'Vejetaryen',
        'vegan' => 'Vegan',
        'gluten_free' => 'Glutensiz',
    ];

    protected $fillable = ['table_menu_section_id', 'name', 'description', 'price', 'price_note', 'image', 'badges', 'sort_order', 'is_active'];

    protected $attributes = ['sort_order' => 0, 'is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer', 'price' => 'decimal:2', 'badges' => 'array'];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(TableMenuSection::class, 'table_menu_section_id');
    }

    public function optionGroups(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TableMenuOptionGroup::class)->orderBy('sort_order')->orderBy('id');
    }
}
