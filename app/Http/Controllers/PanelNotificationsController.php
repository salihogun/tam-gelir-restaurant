<?php

namespace App\Http\Controllers;

use App\Services\Notifications\PanelNotifications;
use Filament\Facades\Filament;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/** Restoran / kurye paneli zil menüsü: 30 sn'de bir özet ve "tümünü okundu say". */
class PanelNotificationsController
{
    private function service(): PanelNotifications
    {
        return PanelNotifications::for(Auth::user(), (string) Filament::getCurrentPanel()?->getId());
    }

    public function feed(): JsonResponse
    {
        $service = $this->service();
        $items = $service->latest(8);
        $first = $items->first();

        return response()->json([
            'unread' => $service->unreadCount(),
            'latest' => $first ? ['key' => $first['key'], 'title' => $first['title'], 'text' => $first['text'], 'url' => $first['url'], 'unread' => $first['unread']] : null,
            'keys' => $items->pluck('key'),
            'html' => view('filament.partials.notification-items', ['items' => $items])->render(),
        ]);
    }

    public function seen(): JsonResponse
    {
        $this->service()->markSeen();

        return response()->json(['ok' => true]);
    }
}
