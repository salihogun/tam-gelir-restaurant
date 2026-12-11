<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * restaurant: restoranın kendi kuryesi (restoran açar, yönetir).
 * freelance: platforma abone olan bağımsız kurye (ileride; şimdilik panele giremez).
 * partner_company: anlaşmalı kurye firması (ileride).
 */
enum CourierType: string implements HasLabel
{
    case Restaurant = 'restaurant';
    case Freelance = 'freelance';
    case PartnerCompany = 'partner_company';

    public function getLabel(): string
    {
        return match ($this) {
            self::Restaurant => 'Restoran kuryesi',
            self::Freelance => 'Bağımsız kurye',
            self::PartnerCompany => 'Kurye firması',
        };
    }
}
