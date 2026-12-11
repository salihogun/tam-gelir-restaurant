<?php

namespace App\Filament\Pages;

use App\Services\Notifications\PanelNotifications;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/** Bildirimler sayfası (restoran ve kurye panelinde aynı görünüm). Açılınca hepsi okundu sayılır. */
class Notifications extends Page
{
    protected static ?string $slug = 'bildirimler';

    protected static ?string $title = 'Bildirimler';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.notifications';

    /** @var array<string, list<array>> */
    public array $groups = [];

    public function mount(): void
    {
        $service = PanelNotifications::for(Auth::user(), (string) Filament::getCurrentPanel()?->getId());
        $items = $service->latest(60);
        $service->markSeen();

        $this->groups = $items->groupBy(fn (array $n) => match (true) {
            $n['at']->isToday() => 'Bugün',
            $n['at']->isYesterday() => 'Dün',
            default => $n['at']->locale('tr')->translatedFormat('j F Y, l'),
        })->map(fn ($g) => $g->map(fn ($n) => ['at' => $n['at']->format('H:i')] + $n)->all())->all();
    }

    public function getSubheading(): ?string
    {
        return Filament::getCurrentPanel()?->getId() === 'kurye'
            ? 'Sana atanan teslimatlar, hazır olan ve iptal edilen siparişler (son 30 gün).'
            : 'Yeni siparişler, kurye hareketleri, masa siparişleri ve değerlendirmeler (son 30 gün).';
    }
}
