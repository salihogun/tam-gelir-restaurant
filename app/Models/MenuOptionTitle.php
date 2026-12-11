<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ürün seçenek grubu (Ekstra Malzemeler, Boyut...).
 */
class MenuOptionTitle extends Model
{
    use BelongsToCurrentRestaurant, HasUniqueSlug;

    protected $fillable = ['name', 'description', 'is_required', 'min_selectable', 'max_selectable'];

    protected $attributes = [
        'description' => '',
        'is_required' => false,
        'min_selectable' => 0,
        'max_selectable' => 1,
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'min_selectable' => 'integer',
            'max_selectable' => 'integer',
        ];
    }

    public function setDescriptionAttribute(?string $value): void
    {
        // Kolon NOT NULL.
        $this->attributes['description'] = $value ?? '';
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(MenuTitleItem::class, 'menu_title_item_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuOptionItem::class);
    }

    protected static function slugCodeLength(): int
    {
        return 10;
    }
}
