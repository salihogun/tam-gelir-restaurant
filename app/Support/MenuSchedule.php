<?php

namespace App\Support;

use App\Models\MenuTitle;
use Carbon\CarbonImmutable;

/**
 * Saat bazlı menü: bir bölüm (ör. Kahvaltı) yalnızca belirli saatlerde ve günlerde sipariş alır.
 * Saat girilmemişse bölüm her zaman açıktır. Bitiş başlangıçtan küçükse gece yarısını geçer (22:00–02:00).
 */
class MenuSchedule
{
    public const SHORT_DAYS = [1 => 'Pzt', 2 => 'Sal', 3 => 'Çar', 4 => 'Per', 5 => 'Cum', 6 => 'Cmt', 7 => 'Paz'];

    public static function isScheduled(MenuTitle $section): bool
    {
        return filled($section->available_from) && filled($section->available_until)
            || ! empty(self::days($section));
    }

    public static function isAvailable(MenuTitle $section, ?CarbonImmutable $at = null): bool
    {
        if (! self::isScheduled($section)) {
            return true;
        }
        $at ??= OpeningHours::now();
        $days = self::days($section);
        $from = $section->available_from ? substr((string) $section->available_from, 0, 5) : null;
        $until = $section->available_until ? substr((string) $section->available_until, 0, 5) : null;

        if (! $from || ! $until) {
            return empty($days) || in_array($at->isoWeekday(), $days, true);
        }

        $now = $at->format('H:i');
        if ($from <= $until) {
            $inTime = $now >= $from && $now < $until;
            $day = $at->isoWeekday();
        } else {
            // Gece yarısını geçen aralık: 00:00 sonrası, önceki günün aralığıdır.
            $inTime = $now >= $from || $now < $until;
            $day = $now < $until ? $at->subDay()->isoWeekday() : $at->isoWeekday();
        }

        return $inTime && (empty($days) || in_array($day, $days, true));
    }

    /** "08:00–11:30 · Hafta içi" */
    public static function label(MenuTitle $section): ?string
    {
        if (! self::isScheduled($section)) {
            return null;
        }
        $parts = [];
        if ($section->available_from && $section->available_until) {
            $parts[] = substr((string) $section->available_from, 0, 5).'–'.substr((string) $section->available_until, 0, 5);
        }
        $days = self::days($section);
        if ($days && count($days) < 7) {
            $parts[] = match ($days) {
                [1, 2, 3, 4, 5] => 'Hafta içi',
                [6, 7] => 'Hafta sonu',
                default => implode(', ', array_map(fn ($d) => self::SHORT_DAYS[$d], $days)),
            };
        }

        return implode(' · ', $parts) ?: null;
    }

    /** @return list<int> */
    public static function days(MenuTitle $section): array
    {
        $days = $section->available_days;
        if (is_string($days)) {
            $days = json_decode($days, true);
        }
        $days = array_values(array_unique(array_map('intval', (array) ($days ?? []))));
        sort($days);

        return count($days) >= 7 ? [] : array_values(array_filter($days, fn ($d) => $d >= 1 && $d <= 7));
    }
}
