<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Masa menüsü seçeneği ve salon ek fiyatı. */
class TableMenuOption extends Model
{
    protected $fillable = ['name', 'extra_price', 'is_available', 'sort_order'];

    protected $attributes = ['extra_price' => 0, 'is_available' => true, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['extra_price' => 'decimal:2', 'is_available' => 'boolean'];
    }
}
