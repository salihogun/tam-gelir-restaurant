<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ana projedeki (tam-gelir) restaurants tablosu. Şema orada yönetilir.
 */
class Restaurant extends Model
{
    use HasUniqueSlug;

    protected static function slugSourceAttribute(): string
    {
        return 'title';
    }

    protected static function slugCodeLength(): int
    {
        return 4;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_open' => 'boolean',
            'auto_hours' => 'boolean',
            'closed_until' => 'datetime',
            'rating_average' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Şu an sipariş alıyor mu? (elle açma/kapama, geçici durdurma, çalışma saatleri ve özel günler) */
    public function isOpenNow(): bool
    {
        return \App\Support\OpeningHours::for($this)->status()['open'];
    }

    /** Müşteriye/panele gösterilecek kısa durum: "Şu an açık · kapanış 23:00", "Kapalı · açılış yarın 10:00". */
    public function openStatusLabel(): string
    {
        return \App\Support\OpeningHours::for($this)->status()['label'];
    }
}
