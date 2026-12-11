<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Masa menüsü bölümü (Kahvaltılar, Sıcak içecekler...). Teslimat menüsünden bağımsızdır. */
class TableMenuSection extends Model
{
    use BelongsToCurrentRestaurant;

    protected $fillable = ['name', 'description', 'sort_order', 'is_active'];

    protected $attributes = ['sort_order' => 0, 'is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(TableMenuItem::class);
    }
}
