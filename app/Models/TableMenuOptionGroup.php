<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Masa menüsü ürününün seçenek grubu (ör. "Boyut", zorunlu, en fazla 1). */
class TableMenuOptionGroup extends Model
{
    use BelongsToCurrentRestaurant;

    protected $fillable = ['name', 'description', 'is_required', 'min_select', 'max_select', 'sort_order'];

    protected $attributes = ['is_required' => false, 'min_select' => 0, 'max_select' => 1, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'min_select' => 'integer', 'max_select' => 'integer'];
    }

    public function options(): HasMany
    {
        return $this->hasMany(TableMenuOption::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Zorunluysa en az 1 seçim. */
    public function minRequired(): int
    {
        return max($this->is_required ? 1 : 0, (int) $this->min_select);
    }
}
