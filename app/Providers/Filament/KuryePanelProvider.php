<?php

namespace App\Providers\Filament;

use App\Filament\Kurye\Pages\Deliveries;
use App\Filament\Kurye\Pages\Notifications;
use App\Http\Controllers\PanelNotificationsController;
use Illuminate\Support\Facades\Route;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Kurye paneli (ayrı adres: KURYE_URL, yerelde http://localhost:8020). Telefon için tasarlandı: kurye kendisine atanan siparişleri görür,
 * teslim alır, müşteriyi numara gizli arar ve teslimat koduyla teslim eder.
 */
class KuryePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('kurye')
            ->path('')
            ->login()
            ->authGuard('kurye')
            ->brandName('TamGelir Kurye')
            ->brandLogo(asset('assets/img/brand/logo-kurye.svg'))
            ->darkModeBrandLogo(asset('assets/img/brand/logo-kurye-white.svg'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('assets/img/brand/icon.svg'))
            ->colors([
                'primary' => Color::hex('#0077B6'),
                'danger' => Color::Rose,
                'gray' => Color::Slate,
                'info' => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'violet' => Color::Violet,
            ])
            ->topNavigation()
            ->pages([
                Deliveries::class,
                Notifications::class,
            ])
            ->authenticatedRoutes(function (): void {
                // Bildirim zili (panel-notifications.js)
                Route::get('bildirimler/ozet', [PanelNotificationsController::class, 'feed'])->middleware('throttle:30,1')->name('notifications.feed');
                Route::post('bildirimler/okundu', [PanelNotificationsController::class, 'seen'])->name('notifications.seen');
            })
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => view('filament.partials.notification-bell')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => '<script src="'.asset('assets/js/panel-notifications.js').'?v=1"></script>',
            )
            ->homeUrl(fn (): string => Deliveries::getUrl(panel: 'kurye'))
            // Giriş sayfasında KVKK aydınlatma metni (konum vb. verilerin işlenmesi)
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => '<p style="text-align:center;font-size:.75rem;color:rgb(100 116 139);margin-top:.5rem">'
                    .'<a href="'.e(config('panels.site_url').'/kvkk/kurye-aydinlatma-metni').'" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline">Kurye KVKK aydınlatma metni</a></p>',
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<meta name="theme-color" content="#0077B6"><link rel="stylesheet" href="'.asset('assets/css/kurye-panel.css').'?v=2">'
                    .'<link rel="stylesheet" href="'.asset('assets/css/panel-notifications.css').'?v=1">',
            )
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
