<?php

namespace App\Services\Restaurants;

use App\Models\Restaurant;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR kodlar: "order" = online sipariş sayfası (/r/{kod}), "table" = masa menüsü (/m/{kod}).
 * Adreste kimlik numarası yoktur, yalnızca restoran kodu.
 */
class RestaurantQr
{
    public const KINDS = ['order', 'table'];

    /** $tableCode: masaya özel QR (masadan sipariş); yoksa genel menü. */
    public static function url(Restaurant $restaurant, string $kind = 'order', ?string $tableCode = null): string
    {
        $base = config('panels.site_url').($kind === 'table' ? '/m/' : '/r/').$restaurant->slug_unique_code;

        return $kind === 'table' && $tableCode ? $base.'/'.$tableCode : $base;
    }

    public static function svg(Restaurant $restaurant, string $kind = 'order', ?string $tableCode = null): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'svgAddXmlHeader' => false,
            'connectPaths' => true,
            'drawLightModules' => false,
        ])))->render(self::url($restaurant, $kind, $tableCode));
    }

    public static function png(Restaurant $restaurant, string $kind = 'order', int $scale = 20, ?string $tableCode = null): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'scale' => $scale,
            'addQuietzone' => true,
        ])))->render(self::url($restaurant, $kind, $tableCode));
    }
}
