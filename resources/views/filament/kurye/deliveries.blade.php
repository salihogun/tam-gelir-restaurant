@php
    use App\Enums\OrderStatus;
    $money = fn ($v) => number_format((float) $v, 2, ',', '.').' ₺';
@endphp
<x-filament-panels::page>
    <div class="tgk" wire:poll.20s>
        @if ($this->isFreelance())
            <x-filament::section>
                <x-slot name="heading">Bağımsız kurye paneli yakında</x-slot>
                Bağımsız kuryeler için sipariş havuzu ve abonelik çok yakında açılacak. Şimdilik yalnızca restoran kuryeleri sipariş alabiliyor.
            </x-filament::section>
        @else
            @unless ($courier->isOnline())
                <div class="tgk-alert">Çevrimdışısın. Sipariş alabilmek için yukarıdaki <b>Mesaiye başla</b> düğmesine bas.</div>
            @endunless

            <div class="tgk-stats">
                <div><span>Aktif</span><b>{{ $stats['active'] }}</b></div>
                <div><span>Bugün teslim</span><b>{{ $stats['today'] }}</b></div>
                <div>
                    <span>Bu ay hak ediş</span>
                    @if ($stats['month'] === null)
                        <b class="tgk-muted">Kapalı</b>
                    @else
                        <b>{{ $stats['month'] }} <small>teslimat</small></b>
                        <small class="tgk-muted">Ücret hesabı yakında</small>
                    @endif
                </div>
            </div>

            <div class="tgk-tabs">
                @foreach (['aktif' => 'Aktif', 'bugun' => 'Bugün', 'gecmis' => 'Geçmiş'] as $key => $label)
                    <button type="button" wire:click="setTab('{{ $key }}')" @class(['is-active' => $tab === $key])>{{ $label }}</button>
                @endforeach
            </div>

            @forelse ($deliveries as $order)
                <article wire:key="d-{{ $order->unique_code }}" @class(['tgk-card', 'is-road' => $order->status === OrderStatus::OnTheWay, 'is-cancel' => $order->status === OrderStatus::Cancelled])>
                    <header>
                        <div>
                            <b>#{{ $order->order_number }}</b>
                            <span class="tgk-badge s{{ $order->status->value }}">{{ $order->status->getLabel() }}</span>
                            @if ($order->isReady()) <span class="tgk-badge s4">Paket hazır</span> @endif
                            @if ($order->delivery_distance_km !== null) <span class="tgk-dist" title="Restorandan kuş uçuşu mesafe">📍 {{ number_format((float) $order->delivery_distance_km, 1, ',', '.') }} km</span> @endif
                        </div>
                        <div class="tgk-price">{{ $money($order->total_price) }}</div>
                    </header>

                    <div class="tgk-row"><span>Restoran</span><div>{{ $order->restaurant?->title }}</div></div>
                    <div class="tgk-row">
                        <span>Müşteri</span>
                        <div>
                            <b>{{ $order->user_full_name }}</b>
                            <div>{{ $order->delivery_address }}</div>
                            <div class="tgk-muted">{{ $order->neighborhood }}, {{ $order->district }}@if ($order->delivery_distance_km !== null) · restorana {{ number_format((float) $order->delivery_distance_km, 1, ',', '.') }} km (kuş uçuşu)@endif</div>
                        </div>
                    </div>
                    <div class="tgk-row">
                        <span>Ödeme</span>
                        <div>
                            @if ($order->is_paid)
                                <span class="tgk-paid">Online ödendi</span>
                            @else
                                <b class="tgk-collect">Tahsil et: {{ $money($order->total_price) }}</b> · {{ $order->payment_method }}
                                @if ($order->needsPosDevice()) <div class="tgk-pos">💳 POS cihazı götür</div> @endif
                            @endif
                        </div>
                    </div>
                    @if ($order->customer_note)
                        <div class="tgk-row"><span>Müşteri notu</span><div>{{ $order->customer_note }}</div></div>
                    @endif
                    @if ($order->internal_restaurant_note)
                        <div class="tgk-row"><span>Restoran notu</span><div>{{ $order->internal_restaurant_note }}</div></div>
                    @endif

                    <details class="tgk-items">
                        <summary>{{ $order->items->sum('quantity') }} ürün</summary>
                        <ul>
                            @foreach ($order->items as $item)
                                <li><b>{{ $item->quantity }}×</b> {{ $item->menu_name }} @if ($item->options_summary)<small class="tgk-muted">— {{ $item->options_summary }}</small>@endif</li>
                            @endforeach
                        </ul>
                    </details>

                    @if ($order->status->isOpen())
                        <footer>
                            @if (in_array($order->status, [OrderStatus::Confirmed, OrderStatus::Preparing], true))
                                {{ ($this->pickUpAction)(['order' => $order->unique_code]) }}
                            @elseif ($order->status === OrderStatus::OnTheWay)
                                {{ ($this->deliverAction)(['order' => $order->unique_code]) }}
                            @endif
                            {{ ($this->callCustomerAction)(['order' => $order->unique_code]) }}
                            <x-filament::button tag="a" color="gray" icon="heroicon-o-map" target="_blank" rel="noopener"
                                href="https://www.google.com/maps/dir/?api=1&destination={{ urlencode(trim($order->delivery_address.', '.$order->neighborhood.', '.$order->district.', '.$order->city)) }}">
                                Yol tarifi
                            </x-filament::button>
                        </footer>
                    @elseif ($order->delivered_at)
                        <div class="tgk-muted">Teslim: {{ $order->delivered_at->format('d.m H:i') }}
                            @if ($order->courier_earning_counted) · <span class="tgk-paid">hak edişe sayıldı</span>@endif
                        </div>
                    @endif
                </article>
            @empty
                <div class="tgk-empty">
                    {{ $tab === 'aktif' ? 'Şu an atanmış siparişin yok. Restoran sipariş atadığında burada görünecek.' : 'Kayıt yok.' }}
                </div>
            @endforelse
        @endif
    </div>
</x-filament-panels::page>
