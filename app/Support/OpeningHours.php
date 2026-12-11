<?php

namespace App\Support;

use App\Models\Restaurant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Restoranın açık/kapalı durumu. Zamanlayıcı (cron) gerekmez: durum her istekte saatlerden hesaplanır.
 *
 * Öncelik: aktif değil > elle kapalı (is_open) > geçici durdurma (closed_until) > özel gün > haftalık saat.
 * auto_hours kapalıysa yalnızca elle açma/kapama ve geçici durdurma geçerlidir.
 * Bu dosya restoran projesinde de aynısıyla bulunur.
 */
class OpeningHours
{
    public const TZ = 'Europe/Istanbul';

    public const DAYS = [1 => 'Pazartesi', 2 => 'Salı', 3 => 'Çarşamba', 4 => 'Perşembe', 5 => 'Cuma', 6 => 'Cumartesi', 7 => 'Pazar'];

    /** @var array<int, self> */
    private static array $cache = [];

    /** @var Collection<int, Collection<int, object>> weekday => [opens_at, closes_at] */
    private Collection $weekly;

    /** @var Collection<string, object> Y-m-d => özel gün */
    private Collection $special;

    private function __construct(private Restaurant $restaurant)
    {
        $this->weekly = DB::table('restaurant_hours')->where('restaurant_id', $restaurant->id)
            ->orderBy('opens_at')->get(['weekday', 'opens_at', 'closes_at'])->groupBy('weekday');
        $today = self::now();
        $this->special = DB::table('restaurant_special_days')->where('restaurant_id', $restaurant->id)
            ->whereBetween('date', [$today->subDay()->toDateString(), $today->addDays(14)->toDateString()])
            ->get()->keyBy(fn ($d) => substr((string) $d->date, 0, 10));
    }

    public static function for(Restaurant $restaurant): self
    {
        return self::$cache[$restaurant->id] ??= new self($restaurant);
    }

    public static function forget(?int $restaurantId = null): void
    {
        if ($restaurantId === null) {
            self::$cache = [];
        } else {
            unset(self::$cache[$restaurantId]);
        }
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TZ);
    }

    /** Haftalık saat girilmiş mi? (otomatik saat açık ama hiç saat yoksa restoran hep kapalı görünür) */
    public function hasWeekly(): bool
    {
        return $this->weekly->isNotEmpty();
    }

    /** O günün zaman aralıkları (özel gün haftalık saatin yerine geçer). Gece yarısını geçen aralık ertesi güne taşar. */
    public function intervals(CarbonImmutable $date): array
    {
        $day = $date->setTimezone(self::TZ)->startOfDay();
        $special = $this->special->get($day->toDateString());
        if ($special) {
            if ($special->is_closed || ! $special->opens_at || ! $special->closes_at) {
                return [];
            }
            $rows = [(object) ['opens_at' => $special->opens_at, 'closes_at' => $special->closes_at]];
        } else {
            $rows = $this->weekly->get($day->isoWeekday(), collect())->all();
        }

        return array_map(function ($row) use ($day) {
            $start = $day->setTimeFromTimeString($row->opens_at);
            $end = $day->setTimeFromTimeString($row->closes_at);
            if ($end <= $start) {
                $end = $end->addDay();
            }

            return [$start, $end];
        }, $rows);
    }

    public function scheduleOpenAt(CarbonImmutable $at): bool
    {
        foreach ([$at->subDay(), $at] as $date) {
            foreach ($this->intervals($date) as [$start, $end]) {
                if ($at >= $start && $at < $end) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Şu andan sonraki ilk açılış (8 gün içinde). */
    public function nextOpening(CarbonImmutable $at): ?CarbonImmutable
    {
        for ($i = 0; $i <= 8; $i++) {
            foreach ($this->intervals($at->addDays($i)) as [$start]) {
                if ($start > $at) {
                    return $start;
                }
            }
        }

        return null;
    }

    /** Açıksa bugünkü kapanış saati. */
    public function closingAt(CarbonImmutable $at): ?CarbonImmutable
    {
        foreach ([$at->subDay(), $at] as $date) {
            foreach ($this->intervals($date) as [$start, $end]) {
                if ($at >= $start && $at < $end) {
                    return $end;
                }
            }
        }

        return null;
    }

    /**
     * @return array{open: bool, reason: string, label: string, until: ?CarbonImmutable}
     *  reason: inactive | manual | paused | schedule | open
     */
    public function status(?CarbonImmutable $at = null): array
    {
        $at ??= self::now();
        $r = $this->restaurant;

        if (! $r->is_active) {
            return ['open' => false, 'reason' => 'inactive', 'label' => 'Yayında değil', 'until' => null];
        }
        if (! $r->is_open) {
            return ['open' => false, 'reason' => 'manual', 'label' => 'Şu an kapalı', 'until' => null];
        }
        if ($r->closed_until && CarbonImmutable::parse($r->closed_until)->setTimezone(self::TZ) > $at) {
            $until = CarbonImmutable::parse($r->closed_until)->setTimezone(self::TZ);

            return ['open' => false, 'reason' => 'paused', 'label' => 'Kısa süreliğine kapalı · açılış '.self::when($until, $at), 'until' => $until];
        }
        if (! $r->auto_hours) {
            return ['open' => true, 'reason' => 'open', 'label' => 'Şu an açık', 'until' => null];
        }
        if ($this->scheduleOpenAt($at)) {
            $close = $this->closingAt($at);

            return ['open' => true, 'reason' => 'open', 'label' => 'Şu an açık'.($close ? ' · kapanış '.$close->format('H:i') : ''), 'until' => $close];
        }
        $next = $this->nextOpening($at);
        $special = $this->special->get($at->toDateString());
        $prefix = $special && $special->note ? $special->note.' · ' : '';

        return ['open' => false, 'reason' => 'schedule', 'label' => $prefix.($next ? 'Kapalı · açılış '.self::when($next, $at) : 'Şu an kapalı'), 'until' => $next];
    }

    /** "14:30", "yarın 10:00", "Cumartesi 09:00" (Türkçe ek gerektirmeyen yazım). */
    public static function when(CarbonImmutable $t, CarbonImmutable $now): string
    {
        $time = $t->format('H:i');
        if ($t->isSameDay($now)) {
            return $time;
        }
        if ($t->isSameDay($now->addDay())) {
            return 'yarın '.$time;
        }

        return self::DAYS[$t->isoWeekday()].' '.$time;
    }

    /** Web sayfası ve Google için haftalık saat listesi. @return array<int, array{day: string, ranges: list<string>}> */
    public function weeklyTable(): array
    {
        $out = [];
        foreach (self::DAYS as $n => $name) {
            $out[$n] = ['day' => $name, 'ranges' => $this->weekly->get($n, collect())
                ->map(fn ($r) => substr($r->opens_at, 0, 5).'–'.substr($r->closes_at, 0, 5))->values()->all()];
        }

        return $out;
    }

    /** schema.org openingHoursSpecification */
    public function schemaOrg(): array
    {
        $map = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

        return $this->weekly->flatMap(fn ($rows, $day) => $rows->map(fn ($r) => [
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => 'https://schema.org/'.$map[$day],
            'opens' => substr($r->opens_at, 0, 5),
            'closes' => substr($r->closes_at, 0, 5),
        ]))->values()->all();
    }
}
