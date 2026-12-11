<?php

/*
 * Aynı kod iki ayrı adreste çalışır:
 *   restoran paneli  -> http://localhost:8010  (PANEL_APP=restoran, varsayılan)
 *   kurye paneli     -> http://localhost:8020  (PANEL_APP=kurye)
 * Her biri kendi oturum çerezini kullanır; aynı tarayıcıda yan yana açılabilir.
 * Canlıda: restoran.tamgelir.com / kurye.tamgelir.com.
 */
return [
    'app' => env('PANEL_APP', 'restoran'),

    // Müşteri sitesi (bağımsız restoran sayfası ve QR kodun açtığı adres). Canlıda: https://tamgelir.com
    'site_url' => rtrim((string) env('SITE_URL', 'http://localhost:8000'), '/'),

    'kurye_url' => rtrim((string) env('KURYE_URL', 'http://localhost:8020'), '/'),
];
