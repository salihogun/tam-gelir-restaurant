{{-- Üst çubuktaki zil: restoran ve kurye panelleri. Veriler notifications.js ile 30 sn'de bir yenilenir. --}}
@php
    $panelId = filament()->getCurrentPanel()->getId();
    $tgnService = \App\Services\Notifications\PanelNotifications::for(auth()->user(), $panelId);
    $tgnUnread = $tgnService->unreadCount();
@endphp
<div class="tgn" data-tgn
     data-feed="{{ route('filament.'.$panelId.'.notifications.feed') }}"
     data-seen="{{ route('filament.'.$panelId.'.notifications.seen') }}"
     data-sound="{{ $panelId === 'kurye' ? '1' : '0' }}">
    <button type="button" class="tgn-bell" data-tgn-toggle aria-haspopup="true" aria-expanded="false"
            aria-label="Bildirimler{{ $tgnUnread ? ' ('.$tgnUnread.' okunmamış)' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
        <span class="tgn-badge" data-tgn-badge @if (! $tgnUnread) hidden @endif>{{ $tgnUnread >= 99 ? '99+' : $tgnUnread }}</span>
    </button>
    <div class="tgn-menu" data-tgn-menu hidden>
        <div class="tgn-head">
            <b>Bildirimler</b>
            <button type="button" class="tgn-read" data-tgn-read>Tümünü okundu say</button>
        </div>
        <div class="tgn-list" data-tgn-list>
            @include('filament.partials.notification-items', ['items' => $tgnService->latest(8)])
        </div>
        <a class="tgn-all" href="{{ \App\Filament\Pages\Notifications::getUrl(panel: $panelId) }}">Tüm bildirimler</a>
    </div>
</div>
