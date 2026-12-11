<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Menü başlığı / bölümü (Kebaplar, Pizzalar...).
 */
class MenuTitle extends Model
{
    use BelongsToCurrentRestaurant, HasUniqueSlug;

    protected $fillable = ['title_name', 'description', 'sort_order', 'is_available', 'available_from', 'available_until', 'available_days'];

    protected $attributes = [
        'description' => '',
        'sort_order' => 0,
        'is_available' => true,
    ];

    protected function casts(): array
    {
        return ['is_available' => 'boolean', 'sort_order' => 'integer', 'available_days' => 'array'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuTitleItem::class);
    }

    public function setDescriptionAttribute(?string $value): void
    {
        // Kolon NOT NULL.
        $this->attributes['description'] = $value ?? '';
    }

    protected static function slugSourceAttribute(): string
    {
        return 'title_name';
    }

    protected static function slugCodeLength(): int
    {
        return 6;
    }
}
