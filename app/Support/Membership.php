<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * İşletme üyelik ayarları ve VIP kontenjanı. Restoran projesinde aynı adlı sınıf aynı tabloyu okur.
 * VIP kontenjanı, VIP olarak onaylanmış başvuru sayısıyla dolar.
 */
final class Membership
{
    public const PLANS = ['vip' => 'Lansman VIP (ücretsiz)', 'standard' => 'Standart'];

    public static function settings(): object
    {
        return DB::table('membership_settings')->orderBy('id')->first()
            ?? (object) ['entry_fee' => null, 'monthly_fee' => null, 'vip_enabled' => false, 'vip_quota' => 0, 'vip_months' => null];
    }

    public static function vipUsed(): int
    {
        return DB::table('business_applications')->where('status', 'approved')->where('plan', 'vip')->count();
    }

    public static function vipRemaining(): int
    {
        $s = self::settings();

        return $s->vip_enabled ? max(0, (int) $s->vip_quota - self::vipUsed()) : 0;
    }

    public static function money($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        $v = (float) $v;

        return number_format($v, fmod($v, 1) == 0 ? 0 : 2, ',', '.').' ₺';
    }

    /** "12 ay ücretsiz" / "süresiz ücretsiz" */
    public static function vipDurationText(): string
    {
        $m = self::settings()->vip_months;

        return $m ? $m.' ay boyunca ücretsiz' : 'süresiz ücretsiz';
    }
}
