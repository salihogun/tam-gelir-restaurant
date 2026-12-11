<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as BaseVerifyCsrfToken;

/**
 * CSRF koruması aynen çalışır (form _token / X-CSRF-TOKEN başlığı), yalnızca "XSRF-TOKEN" çerezi yazılmaz.
 * Site, yönetim, restoran ve kurye aynı alan adında (localhost) farklı portlarda çalıştığı için
 * bu çerez dört sistem arasında ortak olur ve birbirinin üzerine yazar. Hiçbir sayfa onu kullanmıyor.
 */
class VerifyCsrfToken extends BaseVerifyCsrfToken
{
    protected $addHttpCookie = false;
}
