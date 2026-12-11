{{-- Mutfak ekranı: masa siparişi kartı (QR'dan masaya). $card, $key, $stations gelir. --}}
@php $o = $card['order']; @endphp
<article wire:key="kt-{{ $o->token }}" class="kds-card is-table u-{{ $card['urgency'] }} c-{{ $key }}">
    <header>
        <b><span class="kds-table-tag">🍽 {{ $o->table_name }}</span> <span class="kds-table-no">#{{ $o->number }}</span></b>
        <span class="kds-time">
            @if ($key === 'arsiv')
                Servis {{ $o->served_at?->format('H:i') }}
            @else
                {{ $card['minutes'] }} dk
            @endif
        </span>
    </header>
    <div class="kds-meta">
        Masa siparişi · {{ $o->created_at->format('H:i') }}
        @if ($o->customer_name) · {{ $o->customer_name }} @endif
        @if ($card['urgency'] === 'late' && $key !== 'arsiv') <em>GECİKTİ</em> @endif
    </div>

    <ul class="kds-items">
        @foreach ($card['items'] as $row)
            @php $item = $row['item']; @endphp
            <li x-data="{done: localStorage.getItem('kds:T{{ $o->token }}:{{ $item->id }}') === '1'}"
                @click="done = !done; localStorage.setItem('kds:T{{ $o->token }}:{{ $item->id }}', done ? '1' : '0')"
                :class="{done}">
                <div class="kds-item-name"><b>{{ $item->quantity }}×</b> {{ $item->name }}@if ($row['section'] && $stations === []) <small class="kds-station">{{ $row['section'] }}</small>@endif</div>
                @if ($groups = \App\Models\TableOrder::groupedOptions($item))
                    <div class="kds-opt">
                        @foreach ($groups as $title => $choices)
                            <span class="kds-opt-g"><span>{{ $title }}:</span> {{ implode(', ', $choices) }}</span>
                        @endforeach
                    </div>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($card['others'] > 0)
        <div class="kds-others">+{{ $card['others'] }} ürün diğer istasyonda</div>
    @endif
    @if ($o->note)
        <div class="kds-cnote">Müşteri: {{ $o->note }}</div>
    @endif

    <footer>
        @switch($key)
            @case('bekliyor')
                <button type="button" class="b-start" wire:click="tStart('{{ $o->token }}')" wire:loading.attr="disabled">Hazırlamaya başla</button>
                @break
            @case('hazirlaniyor')
                <button type="button" class="b-ready" wire:click="tReady('{{ $o->token }}')" wire:loading.attr="disabled">Hazır ✓</button>
                @break
            @case('hazir')
                <div class="kds-courier">🍽 Garson masaya götürecek</div>
                <div class="kds-row">
                    <button type="button" class="b-undo" x-data="tgTwoTap(() => $wire.tUndoReady('{{ $o->token }}'))" @click="tap()" :class="{armed}" x-text="armed ? 'Emin misin?' : 'Geri al'">Geri al</button>
                    <button type="button" class="b-hand" x-data="tgTwoTap(() => $wire.tServed('{{ $o->token }}'))" @click="tap()" :class="{armed}" x-text="armed ? 'Onaylamak için tekrar dokun' : 'Servis edildi'">Servis edildi</button>
                </div>
                @break
            @default
                <div class="kds-courier">Servis edildi · {{ $o->table_name }}</div>
        @endswitch
    </footer>
</article>
