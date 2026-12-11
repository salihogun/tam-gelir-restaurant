<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToCurrentRestaurant;
use App\Services\Couriers\CourierAutoAssign;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Müşteri siparişi. Siparişleri müşteri sitesi (tam-gelir) oluşturur;
 * restoran paneli yalnızca durumunu ilerletir ve not ekler.
 */
class Order extends Model
{
    use BelongsToCurrentRestaurant, SoftDeletes;

    protected $fillable = ['internal_restaurant_note'];

    /** order_logs.to_status: durum değişmeden kurye atandığında/değiştiğinde. */
    public const LOG_COURIER_ASSIGNED = 'courier_assigned';

    /** order_logs.to_status: mutfak "hazır" dedi (durum Hazırlanıyor kalır, prepared_at dolar). */
    public const LOG_READY = 'ready';

    /** Müşteri iletişim bilgisi restorana gösterilmez; arama platform üzerinden yapılır. */
    protected $hidden = ['user_phone', 'user_email'];

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->unique_code ??= static::newUniqueCode();
        });
    }

    /**
     * Sipariş kodu: "rp1j-2647-yg0z" (3 x 4 küçük harf/rakam). Adreslerde sıralı id yerine kullanılır;
     * panel ve müşteri sitesi aynı kodu kullanır.
     */
    public static function newUniqueCode(): string
    {
        do {
            $code = implode('-', str_split(Str::lower(Str::random(12)), 4));
        } while (static::withoutGlobalScopes()->where('unique_code', $code)->exists());

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'unique_code';
    }

    protected function casts(): array
    {
        return [
            'campaign_summary' => 'array',
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total_price' => 'decimal:2',
            'tip_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'is_paid' => 'boolean',
            'requires_invoice' => 'boolean',
            'estimated_delivery_time' => 'datetime',
            'prepared_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'courier_assigned_at' => 'datetime',
            'receipt_printed_at' => 'datetime',
            'courier_earning_counted' => 'boolean',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class)->withoutGlobalScope('current_restaurant');
    }

    /** Kurye atanabilir mi? Onaylanmış ve henüz teslim edilmemiş/iptal olmamış siparişler. */
    public function canAssignCourier(): bool
    {
        return in_array($this->status, [OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::OnTheWay], true);
    }

    /**
     * Siparişi restoranın kendi kuryesine atar (ya da kuryeyi değiştirir) ve geçmişe yazar.
     */
    public function assignCourier(Courier $courier, ?string $note = null): void
    {
        if (! $this->canAssignCourier()) {
            throw new InvalidArgumentException('Bu siparişe kurye atanamaz.');
        }
        if ($courier->restaurant_id !== $this->restaurant_id || ! $courier->is_active) {
            throw new InvalidArgumentException('Bu kurye atanamaz.');
        }

        $previous = $this->courier;

        DB::transaction(function () use ($courier, $previous): void {
            $this->forceFill([
                'courier_id' => $courier->id,
                'courier_assigned_at' => now(),
            ])->save();

            $name = $courier->fullName();
            $this->writeLog(
                $this->status->logName(),
                self::LOG_COURIER_ASSIGNED,
                $note ?? ($previous && $previous->id !== $courier->id ? "Kurye değişti: {$previous->fullName()} → {$name}" : "Kurye: {$name}"),
            );
        });

        $this->unsetRelation('courier');
        $this->unsetRelation('logs');
    }

    /** Mutfakta hazır, kurye/teslim bekliyor. */
    public function isReady(): bool
    {
        return $this->status === OrderStatus::Preparing && $this->prepared_at !== null;
    }

    /** Mutfak ekranı: sipariş hazır. Durum "Hazırlanıyor" kalır; kurye alınca "Yolda" olur. */
    public function markReady(): void
    {
        if ($this->status !== OrderStatus::Preparing || $this->prepared_at !== null) {
            throw new InvalidArgumentException('Bu sipariş hazır olarak işaretlenemez.');
        }

        DB::transaction(function (): void {
            $this->forceFill(['prepared_at' => now()])->save();
            $this->writeLog(OrderStatus::Preparing->logName(), self::LOG_READY, null);
        });
        $this->unsetRelation('logs');
    }

    /** Yanlışlıkla "hazır"a basıldıysa geri alır. */
    public function undoReady(): void
    {
        if (! $this->isReady()) {
            throw new InvalidArgumentException('Bu sipariş hazır durumda değil.');
        }

        DB::transaction(function (): void {
            $this->forceFill(['prepared_at' => null])->save();
            $this->writeLog(self::LOG_READY, OrderStatus::Preparing->logName(), 'Mutfak "hazır"ı geri aldı');
        });
        $this->unsetRelation('logs');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class)->latest('id');
    }

    /** Açık sipariş, restoranın verdiği tahmini teslim saatini geçti mi? */
    public function isLate(): bool
    {
        return $this->status->isOpen()
            && $this->estimated_delivery_time !== null
            && $this->estimated_delivery_time->isPast();
    }

    public function lateMinutes(): int
    {
        return $this->isLate() ? (int) $this->estimated_delivery_time->diffInMinutes(now()) : 0;
    }

    /** Kapıda kredi kartıyla ödenecekse kurye POS cihazı götürmeli. */
    public function needsPosDevice(): bool
    {
        if ($this->is_paid) {
            return false;
        }

        $method = mb_strtolower((string) $this->payment_method, 'UTF-8');

        return str_contains($method, 'kapıda') && (str_contains($method, 'kart') || str_contains($method, 'pos'));
    }

    /** Müşteri platform üzerinden aranabilir mi? Açık siparişler ve teslimattan sonra kısa bir süre. */
    public function canCallCustomer(): bool
    {
        if ($this->status->isOpen()) {
            return true;
        }

        return $this->status === OrderStatus::Delivered
            && $this->delivered_at?->gt(now()->subMinutes((int) config('services.calls.after_delivery_minutes', 60)));
    }

    /**
     * Durumu değiştirir, ilgili zaman damgasını basar ve order_logs'a kayıt düşer.
     *
     * @param  int|null  $prepMinutes  Onaylarken verilen hazırlık + teslim süresi (dakika)
     */
    public function moveTo(OrderStatus $to, ?string $note = null, ?int $prepMinutes = null): void
    {
        $from = $this->status;

        $allowed = match (true) {
            $to === OrderStatus::Cancelled => $from->canBeCancelled(),
            // Restoran "hazırlamaya başla" adımını atlayıp doğrudan yola çıkarabilir; kurye de onaylı siparişi alabilir.
            $from === OrderStatus::Confirmed && $to === OrderStatus::OnTheWay => true,
            default => $from->next() === $to,
        };
        if (! $allowed) {
            throw new InvalidArgumentException("Sipariş {$from->getLabel()} durumundan {$to->getLabel()} durumuna geçemez.");
        }

        DB::transaction(function () use ($from, $to, $note, $prepMinutes): void {
            $this->status = $to;

            match ($to) {
                OrderStatus::Confirmed => $this->estimated_delivery_time = $prepMinutes ? now()->addMinutes($prepMinutes) : $this->estimated_delivery_time,
                OrderStatus::OnTheWay => [$this->prepared_at ??= now(), $this->shipped_at = now()],
                // Hak ediş: teslim anında kuryenin hak ediş takibi açıksa bu teslimat sayılır.
                OrderStatus::Delivered => [$this->delivered_at = now(), $this->courier_earning_counted = (bool) $this->courier?->earnings_enabled],
                OrderStatus::Cancelled => $this->cancel_reason = $note,
                default => null,
            };

            $this->save();

            $this->writeLog($from->logName(), $to->logName(), $note);
        });

        // Detay sayfası geçmişi yeniden okusun.
        $this->unsetRelation('logs');

        // Gizli restoran puanı: restoranın onay sonrası iptali puan düşürür (yönetim tablosundaki kurala göre).
        if ($to === OrderStatus::Cancelled && Auth::user()?->user_type !== 'courier') {
            // Yeni siparişi reddetmek ile onaylanmış siparişi iptal etmek ayrı kurallardır.
            $code = $from === OrderStatus::Pending ? 'order_rejected_by_restaurant' : 'order_cancelled_by_restaurant';
            \App\Support\RestaurantScore::apply((int) $this->restaurant_id, $code, (int) $this->id, $note);
        }

        // Kurye otomatik atama: onaylanan siparişe çevrimiçi kurye verilir.
        if ($to === OrderStatus::Confirmed && ! $this->courier_id && CourierAutoAssign::enabledFor($this->restaurant_id)) {
            CourierAutoAssign::assign($this);
        }
    }

    /** order_logs kaydı; işlemi yapan restoran ya da kurye. */
    private function writeLog(?string $from, string $to, ?string $note): void
    {
        $request = request();
        $this->logs()->create([
            'user_id' => Auth::id(),
            'user_type' => Auth::user()?->user_type === 'courier' ? 'courier' : 'restaurant',
            'from_status' => $from,
            'to_status' => $to,
            'log_note' => $note,
            'ip_address' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 255) ?: null,
        ]);
    }
}
