@php
    $review = auth()->check() && auth()->user()->hasPermission('settings') ? \App\Models\RestaurantOpeningReview::forCurrent() : null;
@endphp
@if ($review && $review->status !== 'approved' && ! request()->routeIs('filament.restoran.pages.magaza-acilis-bilgileri'))
    <div @class(['tg-open-banner', 'is-info' => $review->status === 'submitted'])>
        @if ($review->status === 'submitted')
            <span><b>Mağaza açılış bilgileriniz incelemede.</b> Onaylanınca restoranınız sitede yayına alınır.</span>
        @else
            <span>
                <b>{{ $review->status === 'changes_requested' ? 'Mağaza açılış bilgilerinizde düzeltme istendi.' : 'Restoranınızın yayına alınması için bilgi bekliyoruz.' }}</b>
                Tabela, iç/dış mekân ve mutfak fotoğrafları (gizli kalır) ile masa, çalışan ve kurye sayılarını gönderin.
            </span>
            <a href="{{ \App\Filament\Pages\OpeningInfo::getUrl() }}">Bilgileri gönder →</a>
        @endif
    </div>
@endif
