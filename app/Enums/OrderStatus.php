<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * orders.status değerleri (tam-gelir migration'ındaki tanım):
 * 0: Beklemede, 1: Onaylandı, 2: Hazırlanıyor, 3: Yolda, 4: Teslim Edildi, 5: İptal
 */
enum OrderStatus: int implements HasColor, HasIcon, HasLabel
{
    case Pending = 0;
    case Confirmed = 1;
    case Preparing = 2;
    case OnTheWay = 3;
    case Delivered = 4;
    case Cancelled = 5;

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Yeni sipariş',
            self::Confirmed => 'Onaylandı',
            self::Preparing => 'Hazırlanıyor',
            self::OnTheWay => 'Yolda',
            self::Delivered => 'Teslim edildi',
            self::Cancelled => 'İptal',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'info',
            self::Confirmed => 'warning',
            self::Preparing => 'violet',
            self::OnTheWay => 'gray',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Pending => Heroicon::OutlinedBellAlert,
            self::Confirmed => Heroicon::OutlinedCheckCircle,
            self::Preparing => Heroicon::OutlinedFire,
            self::OnTheWay => Heroicon::OutlinedTruck,
            self::Delivered => Heroicon::OutlinedHomeModern,
            self::Cancelled => Heroicon::OutlinedXCircle,
        };
    }

    /** order_logs tablosuna yazılan kısa ad. */
    public function logName(): string
    {
        return match ($this) {
            self::Pending => 'pending',
            self::Confirmed => 'confirmed',
            self::Preparing => 'preparing',
            self::OnTheWay => 'on_the_way',
            self::Delivered => 'delivered',
            self::Cancelled => 'cancelled',
        };
    }

    public static function fromLogName(?string $name): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->logName() === $name) {
                return $case;
            }
        }

        return null;
    }

    /** Restoranın bu durumdan geçebileceği bir sonraki adım. */
    public function next(): ?self
    {
        return match ($this) {
            self::Pending => self::Confirmed,
            self::Confirmed => self::Preparing,
            self::Preparing => self::OnTheWay,
            self::OnTheWay => self::Delivered,
            default => null,
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Delivered, self::Cancelled], true);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::Preparing], true);
    }
}
