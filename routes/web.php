<?php

use Illuminate\Support\Facades\Route;

// Tanıtım (/) ve kayıt (/kayit-ol) sayfaları dışındaki her şey Filament restoran panelinden gelir
// (App\Providers\Filament\RestoranPanelProvider, kök adres "/").

// Eski adres: kurye paneli artık kendi adresinde çalışır.
if (config('panels.app') === 'restoran') {
    Route::redirect('kurye', config('panels.kurye_url'));

    // Kök adres: işletme tanıtım sayfası (giriş yapmış restoran doğrudan panele gider).
    Route::get('/', \App\Http\Controllers\PartnerController::class)->name('partner.home');

    // Kayıt ol = işletme başvurusu (giriş gerektirmez); yönetim panelinde onaylanır.
    Route::get('kayit-ol', [\App\Http\Controllers\BusinessApplicationController::class, 'show'])->name('partner.register');
    Route::post('kayit-ol', [\App\Http\Controllers\BusinessApplicationController::class, 'store'])->middleware('throttle:business-apply')->name('partner.register.store');

    // Eski adresler
    Route::redirect('isletme-basvurusu', '/kayit-ol', 301);
    Route::redirect('login', '/giris-yap', 301);
}
