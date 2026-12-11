<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * İşletme başvurusu (restoran / mağaza). Form bu uygulamada (/isletme-basvurusu), inceleme ve onay
 * yönetim panelinde (tam-gelir App\Models\BusinessApplication). Seçenek listeleri iki tarafta aynı tutulmalı.
 */
class BusinessApplication extends Model
{
    public const TYPES = ['restaurant' => 'Restoran', 'store' => 'Mağaza'];

    public const STORE_TYPES = [
        'market' => 'Market / süpermarket',
        'bakkal' => 'Bakkal',
        'sarkuteri' => 'Şarküteri',
        'manav' => 'Manav',
        'kasap' => 'Kasap',
        'firin' => 'Fırın / unlu mamuller',
        'kuruyemis' => 'Kuruyemiş / kahve',
        'su' => 'Su / tüp bayisi',
        'pet' => 'Pet shop',
        'cicek' => 'Çiçekçi',
        'kozmetik' => 'Kozmetik / kişisel bakım',
        'diger' => 'Diğer',
    ];

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::creating(function (self $a): void {
            do {
                $code = implode('-', str_split(Str::lower(Str::random(12)), 4));
            } while (static::where('code', $code)->exists());
            $a->code ??= $code;
        });
    }
}
