<?php

namespace App\Http\Controllers;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Restoran sahibinin panelde çalıştığı şubeyi değiştirir. Yalnızca kendi şubelerine geçebilir;
 * şube kodu (slug_unique_code) kullanılır, id adreste/formda görünmez.
 */
class BranchSwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        $code = (string) $request->input('code');
        $branch = $user?->isRestaurantOwner() ? $user->restaurants->firstWhere('slug_unique_code', $code) : null;
        abort_unless($branch, 403);

        $request->session()->put(User::BRANCH_SESSION_KEY, $branch->slug_unique_code);

        // Açık sayfa diğer şubenin kaydını gösteriyor olabilir: panoya dön.
        return redirect()->to(Filament::getPanel('restoran')->getUrl())
            ->with('tg_branch_switched', $branch->title);
    }
}
