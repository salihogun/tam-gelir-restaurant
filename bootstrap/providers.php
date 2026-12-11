<?php

// Hangi panelin açılacağını PANEL_APP belirler (config/panels.php). Restoran ve kurye
// panelleri ayrı adreslerde, ayrı oturumlarla çalışır.
$panel = $_SERVER['PANEL_APP'] ?? $_ENV['PANEL_APP'] ?? getenv('PANEL_APP') ?: 'restoran';

return [
    App\Providers\AppServiceProvider::class,
    $panel === 'kurye'
        ? App\Providers\Filament\KuryePanelProvider::class
        : App\Providers\Filament\RestoranPanelProvider::class,
];
