@php
    $money = fn ($v) => number_format((float) $v, 2, ',', '.').' ₺';
    $delta = function (?float $p, bool $inverse = false) {
        if ($p === null) return '<small>önceki dönem verisi yok</small>';
        $good = $inverse ? $p <= 0 : $p >= 0;
        return '<small class="'.($good ? 'up' : 'down').'">'.($p >= 0 ? '▲ ' : '▼ ').number_format(abs($p), 1, ',', '.').'% önceki döneme göre</small>';
    };
    $hourMax = max(1, $hours->max());
    $payTotal = max(1, $payments->sum('t'));
@endphp
<x-filament-panels::page>
    <div class="tg-cust-toolbar">
        <x-filament::tabs>
            @foreach ($periods as $key => $label)
                <x-filament::tabs.item :active="$period === $key" wire:click="$set('period', '{{ $key }}')">{{ $label }}</x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>
        <span class="tg-muted" style="font-size:.85rem">{{ $from->format('d.m.Y') }} – {{ $to->format('d.m.Y') }}</span>
    </div>

    <div class="tg-kpis">
        <div><span>Ciro</span><b>{{ $money($current['revenue']) }}</b>{!! $delta($change('revenue')) !!}</div>
        <div><span>Sipariş</span><b>{{ $current['orders'] }}</b>{!! $delta($change('orders')) !!}</div>
        <div><span>Ortalama sepet</span><b>{{ $money($current['avg']) }}</b>{!! $delta($change('avg')) !!}</div>
        <div><span>Müşteri</span><b>{{ $current['customers'] }}</b>{!! $delta($change('customers')) !!}</div>
        <div><span>İptal</span><b>{{ $current['cancelled'] }} <small style="font-size:.8rem">(%{{ number_format($current['cancel_rate'], 1, ',', '.') }})</small></b><small>{{ $money($current['cancelled_amount']) }} kayıp</small></div>
        <div><span>Bahşiş (kurye)</span><b>{{ $money($current['tips']) }}</b></div>
    </div>

    <x-filament::section :heading="$singleDay ? 'Saatlere göre ciro' : 'Günlere göre ciro'" :compact="true">
        <div class="tg-chart">
            @foreach ($series as $p)
                <div class="tg-chart-col" title="{{ $p['label'] }}: {{ $money($p['total']) }} · {{ $p['count'] }} sipariş">
                    <span class="tg-chart-val">{{ $p['total'] > 0 ? number_format($p['total'], 0, ',', '.') : '' }}</span>
                    <i style="height: {{ round($p['total'] / $seriesMax * 100) }}%"></i>
                    <span class="tg-chart-label">{{ $p['label'] }}</span>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <div class="tg-two-col">
        <x-filament::section heading="En çok satan ürünler" :compact="true">
            @forelse ($products as $i => $p)
                <div class="tg-bar-row"><span>{{ $i + 1 }}. {{ $p->menu_name }}</span><span><b>{{ $p->qty }}</b> adet · {{ $money($p->total) }}</span></div>
            @empty
                <span class="tg-muted">Bu dönemde satış yok.</span>
            @endforelse
        </x-filament::section>

        <div style="display:flex;flex-direction:column;gap:1rem">
            <x-filament::section heading="Ödeme yöntemleri" :compact="true">
                @forelse ($payments as $p)
                    <div class="tg-meter">
                        <div class="tg-bar-row" style="border:0;padding-bottom:2px"><span>{{ $p->name }}</span><span>{{ $p->c }} sipariş · {{ $money($p->t) }}</span></div>
                        <div class="tg-meter-track"><i style="width: {{ round($p->t / $payTotal * 100) }}%"></i></div>
                    </div>
                @empty
                    <span class="tg-muted">—</span>
                @endforelse
            </x-filament::section>

            <x-filament::section heading="Yoğun saatler" description="Sipariş sayısı, saat bazında" :compact="true">
                <div class="tg-hours">
                    @foreach ($hours as $h => $c)
                        <div title="{{ sprintf('%02d:00', $h) }} · {{ $c }} sipariş" style="--a: {{ $c ? 0.15 + ($c / $hourMax) * 0.85 : 0.04 }}">
                            <span>{{ sprintf('%02d', $h) }}</span>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        </div>
    </div>
    <p class="tg-muted" style="font-size:.8rem">Ciro, iptal edilmeyen siparişlerin toplamıdır (getirme ücreti ve bahşiş dahil).</p>
</x-filament-panels::page>
