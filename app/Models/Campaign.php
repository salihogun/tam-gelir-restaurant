<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use App\Support\OpeningHours;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Restoran kampanyası. Restoran açmadıkça pasiftir; tarih, gün ve saat aralığı isteğe bağlıdır.
 * Hesaplama App\Services\Shop\CampaignEngine'de (yalnızca müşteri sitesi). Bu model restoran projesinde de var.
 */
class Campaign extends Model
{
    use BelongsToCurrentRestaurant;

    public const TYPES = [
        'first_order' => 'İlk sipariş indirimi',
        'min_amount' => 'Belirli tutar üzeri indirim',
        'bogo' => 'X alana Y bedava',
        'product_discount' => 'Ürün indirimi',
        'happy_hour' => 'Saat bazlı indirim',
        'coupon' => 'Kupon kodu',
        'loyalty' => 'Sadakat puanı',
        'referral' => 'Arkadaşını getir',
        'birthday' => 'Doğum günü',
        'free_delivery' => 'Ücretsiz teslimat',
    ];

    /** Sipariş genelinde indirim yapanlar: aynı siparişte bunlardan yalnızca en avantajlısı uygulanır. */
    public const ORDER_LEVEL = ['first_order', 'min_amount', 'happy_hour', 'coupon', 'referral', 'birthday'];

    /** Ürün bazında indirim yapanlar: her sepet satırına en avantajlı olanı uygulanır. */
    public const ITEM_LEVEL = ['bogo', 'product_discount', 'happy_hour'];

    /** İndirim şekilleri. item_price: eşik tutarı aşınca seçili üründe fiyat oranı (kupon ve tutar üzeri kampanyada). */
    public const KINDS = ['percent' => 'Yüzde (%)', 'fixed' => 'Tutar (₺)', 'item_price' => 'Tutar üzeri ürün fiyatı'];

    /** item_price oranları: ürünün ödenecek fiyatı = fiyat × oran. */
    public const ITEM_RATIOS = ['0' => 'Bedava (0 ₺)', '0.25' => 'Fiyatın 1/4\'ü', '0.3333' => 'Fiyatın 1/3\'ü', '0.5' => 'Yarı fiyat (1/2)'];

    protected $fillable = [
        'type', 'name', 'is_active', 'code', 'discount_kind', 'discount_value', 'max_discount', 'min_subtotal', 'max_subtotal',
        'product_ids', 'buy_qty', 'get_qty', 'settings', 'starts_at', 'ends_at', 'days', 'hours_from', 'hours_until',
        'per_customer_limit', 'total_limit',
    ];

    protected $attributes = ['is_active' => false, 'discount_kind' => 'percent', 'discount_value' => 0, 'used_count' => 0];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'product_ids' => 'array',
            'settings' => 'array',
            'days' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'discount_value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'min_subtotal' => 'decimal:2',
            'max_subtotal' => 'decimal:2',
        ];
    }

    public function setCodeAttribute(?string $value): void
    {
        $value = $value ? Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $value)) : null;
        $this->attributes['code'] = $value ?: null;
    }

    /** Yönetimin oluşturduğu kuponun geçerli olduğu restoranlar (restoranın kendi kampanyalarında boş). */
    public function restaurants(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Restaurant::class, 'campaign_restaurant');
    }

    /** Kupon müşteriye gösterilsin mi (restoran sayfası ve sepette öneri)? Kupon dışı kampanyalar her zaman görünür. */
    public function isPublic(): bool
    {
        return $this->type !== 'coupon' || (bool) $this->setting('public', false);
    }

    public function isAdminCoupon(): bool
    {
        return $this->created_by === 'admin';
    }

    /** item_price: ürünün ödenecek fiyat oranı (0 = bedava). */
    public function itemRatio(): float
    {
        return max(0.0, min(1.0, (float) $this->setting('item_ratio', 0)));
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }

    /** @return list<int> */
    public function productIds(): array
    {
        return array_values(array_map('intval', (array) ($this->product_ids ?? [])));
    }

    /** Tarih, gün, saat ve toplam kullanım sınırına göre şu an geçerli mi? */
    public function isLiveAt(?CarbonImmutable $at = null): bool
    {
        $at ??= OpeningHours::now();
        if (! $this->is_active) {
            return false;
        }
        if ($this->starts_at && $at < CarbonImmutable::parse($this->starts_at)->setTimezone(OpeningHours::TZ)) {
            return false;
        }
        if ($this->ends_at && $at > CarbonImmutable::parse($this->ends_at)->setTimezone(OpeningHours::TZ)) {
            return false;
        }
        if ($this->total_limit && $this->used_count >= $this->total_limit) {
            return false;
        }
        $days = array_map('intval', (array) ($this->days ?? []));
        $from = $this->hours_from ? substr((string) $this->hours_from, 0, 5) : null;
        $until = $this->hours_until ? substr((string) $this->hours_until, 0, 5) : null;
        $day = $at->isoWeekday();
        if ($from && $until) {
            $now = $at->format('H:i');
            if ($from <= $until) {
                if ($now < $from || $now >= $until) {
                    return false;
                }
            } else {
                if (! ($now >= $from || $now < $until)) {
                    return false;
                }
                if ($now < $until) {
                    $day = $at->subDay()->isoWeekday();
                }
            }
        }

        return ! $days || count($days) >= 7 || in_array($day, $days, true);
    }

    /** Müşteriye gösterilen kısa açıklama: "%15 indirim", "50 ₺ indirim", "1 alana 1 bedava". */
    public function benefitText(): string
    {
        return match ($this->type) {
            'bogo' => ($this->buy_qty ?: 1).' alana '.($this->get_qty ?: 1).' bedava',
            'free_delivery' => 'Ücretsiz teslimat',
            'loyalty' => 'Her '.self::num($this->setting('spend_per_point', 10)).' ₺ harcamaya 1 puan',
            'referral' => 'Arkadaşına '.$this->amountText().' indirim',
            default => $this->discount_kind === 'item_price'
                ? self::num($this->min_subtotal).' ₺ üzerine '.mb_strtolower($this->amountText())
                : $this->amountText().' indirim',
        };
    }

    public function amountText(): string
    {
        if ($this->discount_kind === 'item_price') {
            $ratio = $this->itemRatio();

            return match (true) {
                $ratio <= 0 => 'Ürün bedava',
                abs($ratio - 0.5) < 0.01 => 'Ürün yarı fiyata',
                default => 'Ürün 1/'.round(1 / $ratio).' fiyata',
            };
        }

        return $this->discount_kind === 'fixed'
            ? self::num($this->discount_value).' ₺'
            : '%'.self::num($this->discount_value);
    }

    /** Kampanya koşulları tek satırda: "300 ₺ üzeri · 17:00–19:00 · Hafta içi" */
    public function conditionsText(): string
    {
        $parts = [];
        if ((float) $this->min_subtotal > 0) {
            $parts[] = self::num($this->min_subtotal).' ₺ üzeri';
        }
        if ((float) $this->max_subtotal > 0) {
            $parts[] = self::num($this->max_subtotal).' ₺\'ye kadar';
        }
        if ($this->hours_from && $this->hours_until) {
            $parts[] = substr((string) $this->hours_from, 0, 5).'–'.substr((string) $this->hours_until, 0, 5);
        }
        $days = array_map('intval', (array) ($this->days ?? []));
        sort($days);
        if ($days && count($days) < 7) {
            $short = [1 => 'Pzt', 2 => 'Sal', 3 => 'Çar', 4 => 'Per', 5 => 'Cum', 6 => 'Cmt', 7 => 'Paz'];
            $parts[] = match ($days) {
                [1, 2, 3, 4, 5] => 'Hafta içi',
                [6, 7] => 'Hafta sonu',
                default => implode(', ', array_map(fn ($d) => $short[$d] ?? $d, $days)),
            };
        }
        if ($this->ends_at) {
            $parts[] = CarbonImmutable::parse($this->ends_at)->setTimezone(OpeningHours::TZ)->format('d.m.Y').' tarihine kadar';
        }

        return implode(' · ', $parts);
    }

    public static function num(mixed $v): string
    {
        $f = (float) $v;

        return fmod($f, 1.0) == 0.0 ? number_format($f, 0, ',', '.') : number_format($f, 2, ',', '.');
    }
}
