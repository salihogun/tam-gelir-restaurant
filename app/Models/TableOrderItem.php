<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Masa siparişi satırı: ad ve fiyat sipariş anındaki masa menüsünden kopyalanır. */
class TableOrderItem extends Model
{
    protected $guarded = ['id'];

    /** "Büyük, Ekstra peynir" */
    public function optionsText(): string
    {
        return collect($this->options ?? [])->pluck('name')->implode(', ');
    }

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'line_total' => 'decimal:2', 'quantity' => 'integer', 'options' => 'array'];
    }
}
