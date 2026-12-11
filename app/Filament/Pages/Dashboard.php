<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/** Panel ana sayfası /panel adresinde; kök adres (/) işletme tanıtım sayfasıdır (PartnerController). */
class Dashboard extends BaseDashboard
{
    protected static string $routePath = '/panel';
}
