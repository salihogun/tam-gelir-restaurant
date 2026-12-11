<?php

namespace App\Filament\Pages;

use App\Models\Restaurant;
use App\Models\RestaurantOrderSetting;
use App\Models\TableMenuItem;
use App\Services\Restaurants\RestaurantQr;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Restoranın kendi sipariş sayfası ve QR kodu: masaya, paket poşetine, vitrine, Instagram profiline konur.
 * Müşteri bu adresten gelince pazaryeri menüsü görünmez; sepet ve ödeme de aynı sade görünümde kalır.
 */
class RestaurantPage extends Page
{
    protected static ?string $slug = 'restoran-sayfasi';

    protected static ?string $title = 'Restoran sayfası & QR';

    protected static ?string $navigationLabel = 'Sayfa & QR kod';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.restaurant-page';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('settings');
    }

    public function restaurant(): Restaurant
    {
        return auth()->user()->currentRestaurant();
    }

    public function getViewData(): array
    {
        $restaurant = $this->restaurant();

        return [
            'restaurant' => $restaurant,
            'url' => RestaurantQr::url($restaurant),
            'svg' => RestaurantQr::svg($restaurant),
            'tableUrl' => RestaurantQr::url($restaurant, 'table'),
            'tableSvg' => RestaurantQr::svg($restaurant, 'table'),
            'tableMenu' => RestaurantOrderSetting::forRestaurant($restaurant->id),
            'tableItemCount' => TableMenuItem::query()->where('is_active', true)->count(),
        ];
    }

    public function downloadPng(string $kind = 'order'): StreamedResponse
    {
        $kind = $this->kind($kind);
        $restaurant = $this->restaurant();
        $png = RestaurantQr::png($restaurant, $kind);

        return response()->streamDownload(fn () => print($png), $this->fileName($restaurant, $kind).'.png', ['Content-Type' => 'image/png']);
    }

    public function downloadSvg(string $kind = 'order'): StreamedResponse
    {
        $kind = $this->kind($kind);
        $restaurant = $this->restaurant();
        $svg = '<?xml version="1.0" encoding="UTF-8"?>'."\n".RestaurantQr::svg($restaurant, $kind);

        return response()->streamDownload(fn () => print($svg), $this->fileName($restaurant, $kind).'.svg', ['Content-Type' => 'image/svg+xml']);
    }

    private function kind(string $kind): string
    {
        return in_array($kind, RestaurantQr::KINDS, true) ? $kind : 'order';
    }

    private function fileName(Restaurant $restaurant, string $kind): string
    {
        return ($kind === 'table' ? 'masa-menusu-qr-' : 'siparis-qr-').(Str::slug($restaurant->title) ?: 'restoran');
    }
}
