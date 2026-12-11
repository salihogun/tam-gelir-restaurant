<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Restoranın online sipariş sayfası ayarları (tema, renk, kapak, tanıtım, SEO). Satır yoksa varsayılanlar.
 */
class RestaurantStorefront extends Model
{
    public const DEFAULT_THEME = 'klasik';

    /** Panelde sunulan vurgu renkleri (hepsi beyaz yazıyla yeterli kontrast verir). */
    public const ACCENTS = [
        '#ff0018' => 'TamGelir kırmızısı',
        '#c8102e' => 'Bordo',
        '#ff5a1f' => 'Turuncu',
        '#d97706' => 'Hardal',
        '#1f7a4d' => 'Zeytin yeşili',
        '#0f766e' => 'Petrol',
        '#1d4ed8' => 'Lacivert',
        '#7c3aed' => 'Mor',
        '#be185d' => 'Fuşya',
        '#3f3f46' => 'Antrasit',
    ];

    protected $fillable = ['theme', 'accent_color', 'tagline', 'about', 'cover_image', 'show_item_images', 'seo_title', 'seo_description'];

    protected $attributes = ['theme' => self::DEFAULT_THEME, 'show_item_images' => true];

    protected function casts(): array
    {
        return ['show_item_images' => 'boolean'];
    }

    public static function forRestaurant(int $restaurantId): self
    {
        return static::query()->where('restaurant_id', $restaurantId)->first()
            ?? (new static)->forceFill(['restaurant_id' => $restaurantId]);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    /** Seçili tema; artık yoksa / restorana ait değilse klasik temaya düşer. */
    public function resolveTheme(?string $override = null): StorefrontTheme
    {
        $available = StorefrontTheme::query()->availableFor($this->restaurant_id)->get()->keyBy('key');

        return $available[$override ?? ''] ?? $available[$this->theme] ?? $available[self::DEFAULT_THEME]
            ?? $available->first() ?? new StorefrontTheme(['key' => 'klasik', 'name' => 'Klasik', 'view' => 'standard', 'layout' => 'list', 'default_accent' => '#ff0018']);
    }

    public function accentFor(StorefrontTheme $theme): string
    {
        $color = $this->accent_color ?: $theme->default_accent;

        return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $color) ? strtolower($color) : '#ff0018';
    }
}
