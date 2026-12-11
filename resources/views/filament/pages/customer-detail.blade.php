@php $money = fn ($v) => number_format((float) $v, 2, ',', '.').' ₺'; @endphp
<x-filament-panels::page>
    <div class="tg-kpis">
        <div><span>Segment</span><b>{{ $summary['segment'] }}</b></div>
        <div><span>Sipariş</span><b>{{ $summary['orders'] }}</b><small>{{ $summary['completed'] }} teslim · {{ $summary['cancelled'] }} iptal</small></div>
        <div><span>Toplam harcama</span><b>{{ $money($summary['spent']) }}</b></div>
        <div><span>Ortalama sepet</span><b>{{ $money($summary['avg']) }}</b></div>
        <div><span>İlk / son sipariş</span><b style="font-size:1rem">{{ $summary['first_at']?->format('d.m.Y') }} – {{ $summary['last_at']?->format('d.m.Y') }}</b></div>
    </div>

    <div class="tg-two-col">
        <x-filament::section heading="En çok sipariş ettikleri" :compact="true">
            @forelse ($favorites as $fav)
                <div class="tg-bar-row"><span>{{ $fav->menu_name }}</span><b>{{ $fav->qty }} adet</b></div>
            @empty
                <span class="tg-muted">—</span>
            @endforelse
        </x-filament::section>
        <x-filament::section heading="Son notları" :compact="true">
            @forelse ($orders->whereNotNull('customer_note')->take(5) as $o)
                <div class="tg-bar-row"><span>{{ $o->customer_note }}</span><small class="tg-muted">{{ $o->created_at->format('d.m') }}</small></div>
            @empty
                <span class="tg-muted">Not bırakmamış.</span>
            @endforelse
        </x-filament::section>
    </div>

    <x-filament::section heading="Siparişleri" :compact="true">
        <table class="tg-table">
            <thead><tr><th>Sipariş</th><th>Tarih</th><th>Durum</th><th>Ödeme</th><th>Tutar</th></tr></thead>
            <tbody>
            @foreach ($orders as $o)
                <tr>
                    <td><x-filament::link :href="\App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $o])">#{{ $o->order_number }}</x-filament::link></td>
                    <td>{{ $o->created_at->format('d.m.Y H:i') }}</td>
                    <td><x-filament::badge :color="$o->status->getColor()">{{ $o->status->getLabel() }}</x-filament::badge></td>
                    <td>{{ $o->payment_method }}</td>
                    <td>{{ $money($o->total_price) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
