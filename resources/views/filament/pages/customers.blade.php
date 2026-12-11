@php $money = fn ($v) => number_format((float) $v, 2, ',', '.').' ₺'; @endphp
<x-filament-panels::page>
    <div class="tg-cust-toolbar">
        <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass" class="tg-cust-search">
            <x-filament::input type="search" wire:model.live.debounce.400ms="search" placeholder="Müşteri adı ara" />
        </x-filament::input.wrapper>
        <x-filament::tabs>
            <x-filament::tabs.item :active="$sort === 'son'" wire:click="$set('sort', 'son')">Son sipariş</x-filament::tabs.item>
            <x-filament::tabs.item :active="$sort === 'siparis'" wire:click="$set('sort', 'siparis')">En çok sipariş</x-filament::tabs.item>
            <x-filament::tabs.item :active="$sort === 'harcama'" wire:click="$set('sort', 'harcama')">En çok harcama</x-filament::tabs.item>
        </x-filament::tabs>
    </div>

    <x-filament::section :compact="true">
        <table class="tg-table">
            <thead>
            <tr><th>Müşteri</th><th>Sipariş</th><th>Harcama</th><th>Ort. sepet</th><th>İlk sipariş</th><th>Son sipariş</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                @php
                    $valid = $row->orders_count - $row->cancelled_count;
                    $segment = \App\Services\Customers\CustomerHistory::segment($valid);
                @endphp
                <tr>
                    <td>
                        <b>{{ $row->name }}</b>
                        <div><span @class(['tg-seg', 'is-loyal' => $valid >= 10, 'is-regular' => $valid >= 3 && $valid < 10])>{{ $segment }}</span></div>
                    </td>
                    <td>{{ $row->orders_count }} @if ($row->cancelled_count)<small class="tg-muted">({{ $row->cancelled_count }} iptal)</small>@endif</td>
                    <td>{{ $money($row->spent) }}</td>
                    <td>{{ $money($valid ? $row->spent / $valid : 0) }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($row->first_at)->format('d.m.Y') }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($row->last_at)->diffForHumans() }}</td>
                    <td><x-filament::link :href="\App\Filament\Pages\CustomerDetail::getUrl(['customer' => $keyFor((int) $row->user_id)])">Geçmiş</x-filament::link></td>
                </tr>
            @empty
                <tr><td colspan="7" class="tg-muted" style="text-align:center;padding:2rem">Müşteri bulunamadı.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="margin-top:1rem">{{ $rows->links() }}</div>
    </x-filament::section>
    <p class="tg-muted" style="font-size:.8rem">Müşterilerin telefon ve e-posta bilgileri gizlidir; yalnızca bu restorana verdikleri siparişler görünür.</p>
</x-filament-panels::page>
