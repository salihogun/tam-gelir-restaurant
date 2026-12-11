<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Seçenek grubundaki tek seçenek (Ekstra Peynir +15 ₺).
 */
class MenuOptionItem extends Model
{
    use BelongsToCurrentRestaurant, HasUniqueSlug;

    protected $fillable = ['name', 'additional_price', 'is_available'];

    protected $attributes = [
        'additional_price' => 0,
        'is_available' => true,
    ];

    protected function casts(): array
    {
        return [
            'additional_price' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    protected static function slugCodeLength(): int
    {
        return 12;
    }

    public function optionTitle(): BelongsTo
    {
        return $this->belongsTo(MenuOptionTitle::class, 'menu_option_title_id');
    }
}
