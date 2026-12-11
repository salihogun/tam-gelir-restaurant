<?php

namespace App\Providers;

use App\Models\RestaurantStaff;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Services\Calls\CallBridge::class, fn () => match (config('services.calls.driver')) {
            default => new \App\Services\Calls\LogCallBridge,
        });
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // İşletme başvurusu: IP başına dakikada 5 gönderim.
        \Illuminate\Support\Facades\RateLimiter::for('business-apply', fn (\Illuminate\Http\Request $request) => \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by('biz-apply|'.$request->ip()));

        // Personelin son girişi (Personel listesinde görünür).
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User && $event->user->user_type === 'restaurant') {
                RestaurantStaff::query()->where('user_id', $event->user->getAuthIdentifier())->update(['last_login_at' => now()]);
            }
        });
    }
}
