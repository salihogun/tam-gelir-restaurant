<?php

namespace App\Providers\Filament;

use App\Http\Controllers\OrderReceiptController;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Kitchen;
use App\Http\Controllers\OrderAlertsController;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Restoran (partner) paneli.
 * Kök adres (/) işletme tanıtım sayfası, /giris-yap giriş, /kayit-ol başvuru; panel ana sayfası /panel.
 */
class RestoranPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('restoran')
            ->path('')
            ->login()
            ->loginRouteSlug('giris-yap')
            // Kök adres tanıtım sayfası; logo ve giriş sonrası panel ana sayfası /panel.
            ->homeUrl(fn (): string => Dashboard::getUrl(panel: 'restoran'))
            ->authGuard('restoran')
            ->profile()
            ->brandName('TamGelir Restoran')
            ->brandLogo(asset('assets/img/brand/logo-restoran.svg'))
            ->darkModeBrandLogo(asset('assets/img/brand/logo-restoran-white.svg'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('assets/img/brand/icon.svg'))
            ->colors([
                'primary' => Color::hex('#0077B6'),
                'danger' => Color::Rose,
                'gray' => Color::Slate,
                'info' => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                // Sipariş durumu: hazırlanıyor (mor)
                'violet' => Color::Violet,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->authenticatedRoutes(function (): void {
                // Termal yazıcı fişi (filament.restoran.orders.receipt)
                Route::get('siparisler/{order}/fis', OrderReceiptController::class)->name('orders.receipt');
                // Yeni sipariş zili / onaylanmayan sipariş uyarısı (order-alerts.js)
                Route::get('bildirim/siparisler', OrderAlertsController::class)->name('orders.alerts');
                Route::get('fis/deneme', fn () => view('receipts.test', [
                    'restaurant' => auth()->user()->currentRestaurant()?->title,
                    'paperWidth' => config('services.receipt.paper_width', '80mm'),
                ]))->name('receipt.test');
                Route::post('bildirim/siparisler/{order}/yazdir', [OrderAlertsController::class, 'claim'])->name('orders.print-claim');
                // Masa kartı (QR): yazdırılabilir A6. ?tur=masa: menü QR'ı; ?masa=kod1,kod2 / ?masa=hepsi: masaya özel kartlar.
                Route::get('restoran-sayfasi/masa-karti', \App\Http\Controllers\TableCardController::class)->name('restaurant.table-card');
                // Şube değiştir (birden fazla şubesi olan sahip).
                Route::post('sube-degistir', \App\Http\Controllers\BranchSwitchController::class)->name('branch.switch');
                // Bildirim zili (panel-notifications.js)
                Route::get('bildirimler/ozet', [\App\Http\Controllers\PanelNotificationsController::class, 'feed'])->middleware('throttle:30,1')->name('notifications.feed');
                Route::post('bildirimler/okundu', [\App\Http\Controllers\PanelNotificationsController::class, 'seen'])->name('notifications.seen');
            })
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => view('filament.partials.notification-bell')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => '<script src="'.asset('assets/js/receipt-print.js').'?v=1"></script>'
                    .'<meta name="tg-alerts-url" content="'.e(route('filament.restoran.orders.alerts')).'">'
                    .'<script src="'.asset('assets/js/order-alerts.js').'?v=2"></script>'
                    .'<script src="'.asset('assets/js/panel-notifications.js').'?v=1"></script>',
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="stylesheet" href="'.asset('assets/css/restoran-panel.css').'?v=23">'
                    .'<link rel="stylesheet" href="'.asset('assets/css/panel-notifications.css').'?v=1">',
            )
            // Giriş sayfasında başvuru bağlantısı
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => '<p style="text-align:center;font-size:.875rem;color:rgb(100 116 139);margin-top:.25rem">Henüz üye değil misin? '
                    .'<a href="'.e(route('partner.register')).'" style="color:#0077B6;font-weight:600">İşletmeni ekle</a></p>'
                    .'<p style="text-align:center;font-size:.75rem;color:rgb(100 116 139);margin-top:.5rem">'
                    .'<a href="'.e(config('panels.site_url').'/kvkk/uye-isyeri-aydinlatma-metni').'" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline">Üye işyeri KVKK aydınlatma metni</a></p>',
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                fn (): string => view('filament.partials.opening-banner')->render(),
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => view('filament.partials.branch-switcher')->render(),
            )
            // Mutfak ekranı: yalnızca o sayfada koyu KDS stili
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="stylesheet" href="'.asset('assets/css/kds.css').'?v=7"><meta name="theme-color" content="#0f1115">',
                scopes: Kitchen::class,
            )
            // Menüde "Mutfak ekranı": her tıklamada yeni sekmede açılır (mutfaktaki ekrana yansıtmak için).
            ->navigationItems([
                NavigationItem::make('Mutfak ekranı')
                    ->url(fn (): string => Kitchen::getUrl(panel: 'restoran'))
                    ->openUrlInNewTab()
                    ->visible(fn (): bool => Kitchen::canAccess())
                    ->icon(Heroicon::OutlinedFire)
                    ->sort(1),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
