<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Ana projedeki (tam-gelir) biçim: slug = "ad-kod", slug_unique_code = rastgele kod.
 * Ad değişince slug güncellenir, kod sabit kalır (eski bağlantılar kodla bulunabilir).
 *
 * Kod uzunlukları: restoran 4, menü bölümü 6, ürün 8, seçenek grubu 10, seçenek 12.
 */
trait HasUniqueSlug
{
    public static function bootHasUniqueSlug(): void
    {
        static::saving(function ($model): void {
            if (! $model->slug_unique_code) {
                $model->slug_unique_code = static::newUniqueSlugCode();
            }

            $source = static::slugSourceAttribute();
            if (! $model->slug || $model->isDirty($source)) {
                $model->slug = Str::slug((string) $model->{$source}).'-'.$model->slug_unique_code;
            }
        });
    }

    /** Aynı kod tekrar üretilirse yeniden dener (kod tüm restoranlarda benzersiz olmalı). */
    protected static function newUniqueSlugCode(): string
    {
        do {
            $code = Str::lower(Str::random(static::slugCodeLength()));
        } while (static::withoutGlobalScopes()->where('slug_unique_code', $code)->exists());

        return $code;
    }

    /** Slug'ın üretildiği kolon. */
    protected static function slugSourceAttribute(): string
    {
        return 'name';
    }

    abstract protected static function slugCodeLength(): int;
}
