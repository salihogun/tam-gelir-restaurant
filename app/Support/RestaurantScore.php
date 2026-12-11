<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Restoranların gizli iç puanı (en çok 10.0). Kural puanı "restaurant_score_rules" tablosundan okunur;
 * her olay "restaurant_score_events" a yazılır, puan olayların toplamından yeniden hesaplanır.
 * Müşteri ve restoran tarafında hiçbir yerde gösterilmez; yalnızca yönetim panelinde.
 * (Bu dosyanın aynısı restoran uygulamasında da vardır; ikisini birlikte güncelle.)
 */
class RestaurantScore
{
    public const START = 10.0;

    public const MAX = 10.0;

    public const MIN = 0.0;

    /** Kuralı uygular. Aynı sipariş + aynı kural ikinci kez işlenmez; $oncePerDay açıksa aynı gün bir kez işlenir. Uygulandıysa true. */
    public static function apply(int $restaurantId, string $code, ?int $orderId = null, ?string $note = null, ?int $by = null, bool $oncePerDay = false, ?\Carbon\CarbonInterface $since = null): bool
    {
        $rule = DB::table('restaurant_score_rules')->where('code', $code)->where('is_active', true)->first();
        if (! $rule) {
            return false;
        }
        if ($orderId && DB::table('restaurant_score_events')->where(['restaurant_id' => $restaurantId, 'code' => $code, 'order_id' => $orderId])->exists()) {
            return false;
        }

        // Günlük kurallar (ör. tatil moduna alma): aynı gün tekrar tekrar puan düşürmez.
        if ($oncePerDay && DB::table('restaurant_score_events')->where(['restaurant_id' => $restaurantId, 'code' => $code])->whereDate('created_at', today())->exists()) {
            return false;
        }

        // Dönemlik kurallar (haftalık / aylık ödüller): $since sonrasında aynı kural varsa tekrar işlenmez.
        if ($since && DB::table('restaurant_score_events')->where(['restaurant_id' => $restaurantId, 'code' => $code])->where('created_at', '>=', $since)->exists()) {
            return false;
        }

        DB::table('restaurant_score_events')->insert([
            'restaurant_id' => $restaurantId, 'rule_id' => $rule->id, 'code' => $rule->code, 'label' => $rule->label,
            'points' => $rule->points, 'order_id' => $orderId, 'note' => $note ? mb_substr($note, 0, 255) : null,
            'created_by' => $by, 'created_at' => now(),
        ]);
        self::recalc($restaurantId);

        return true;
    }

    /** Puanı olayların toplamından hesaplar (0–10 arasında tutulur). */
    public static function recalc(int $restaurantId): float
    {
        $sum = (float) DB::table('restaurant_score_events')->where('restaurant_id', $restaurantId)->sum('points');
        $score = round(max(self::MIN, min(self::MAX, self::START + $sum)), 1);
        DB::table('restaurants')->where('id', $restaurantId)->update(['internal_score' => $score]);

        return $score;
    }
}
