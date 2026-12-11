<?php

namespace App\Http\Controllers;

use App\Filament\Pages\Dashboard;
use App\Support\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Restoran sitesinin kök adresi: işletmelere TamGelir'i anlatan tanıtım sayfası. */
class PartnerController
{
    public function __invoke(): View|RedirectResponse
    {
        $user = Auth::guard('restoran')->user();
        // Girişten sonra Filament kök adrese döner; panele girebilen kullanıcıyı panele gönder.
        if ($user && $user->user_type === 'restaurant' && $user->currentRestaurant()) {
            return redirect()->to(Dashboard::getUrl(panel: 'restoran'));
        }

        return view('partner.home', [
            'cuisines' => DB::table('cuisines')->where('is_active', true)->count(),
            'membership' => Membership::settings(),
            'vipRemaining' => Membership::vipRemaining(),
        ]);
    }
}
