<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum VehicleType: string implements HasIcon, HasLabel
{
    case Motorcycle = 'motorcycle';
    case Bicycle = 'bicycle';
    case Car = 'car';
    case Foot = 'foot';

    public function getLabel(): string
    {
        return match ($this) {
            self::Motorcycle => 'Motosiklet',
            self::Bicycle => 'Bisiklet',
            self::Car => 'Otomobil',
            self::Foot => 'Yaya',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Car => Heroicon::OutlinedTruck,
            self::Foot => Heroicon::OutlinedUser,
            default => Heroicon::OutlinedBolt,
        };
    }
}
