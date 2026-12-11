<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sipariş satırı. Ürün adı, fiyat ve seçenekler sipariş anındaki halleriyle saklanır (snapshot).
 * Restoran kontrolü üst sipariş üzerinden yapılır; bu tablo yalnızca Order::items() ile okunur.
 */
class OrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'item_discount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'quantity' => 'integer',
            'selected_options' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Seçenekleri gruba göre toplar: ['Ekstralar' => [['choice' => 'Kaşar', 'price' => 10.0], ...]].
     *
     * @return array<string, list<array{choice: string, price: float}>>
     */
    public function groupedOptions(): array
    {
        $groups = [];
        foreach ($this->selected_options ?? [] as $option) {
            $groups[$option['title'] ?? 'Seçenek'][] = [
                'choice' => (string) ($option['choice'] ?? ''),
                'price' => (float) ($option['price'] ?? 0),
            ];
        }

        return $groups;
    }

    /** "Boyut: Büyük (+15 ₺) · Sos: Acı Sos" biçiminde seçenek özeti. */
    public function getOptionsSummaryAttribute(): ?string
    {
        $options = $this->selected_options ?? [];
        if ($options === []) {
            return null;
        }

        return collect($options)->map(function (array $option): string {
            $text = trim(($option['title'] ?? '').': '.($option['choice'] ?? ''), ': ');
            $price = (float) ($option['price'] ?? 0);

            return $price > 0 ? $text.' (+'.number_format($price, 2, ',', '.').' ₺)' : $text;
        })->implode(' · ');
    }
}
