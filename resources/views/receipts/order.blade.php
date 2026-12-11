@php
    /** @var \App\Models\Order $order */
    $money = fn ($v): string => number_format((float) $v, 2, ',', '.').' ₺';
@endphp
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Fiş #{{ $order->order_number }}</title>
    <style>
        @page { size: {{ $paperWidth }} auto; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; }
        body {
            width: {{ $paperWidth }};
            padding: 3mm 3mm 8mm;
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 12px;
            line-height: 1.35;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .center { text-align: center; }
        .brand { font-size: 11px; letter-spacing: .08em; }
        .restaurant { font-size: 16px; font-weight: 800; text-transform: uppercase; }
        .order-no { font-size: 24px; font-weight: 900; margin: 2mm 0 1mm; }
        .muted { font-size: 11px; }
        hr { border: 0; border-top: 1px dashed #000; margin: 2.5mm 0; }
        hr.solid { border-top: 2px solid #000; }
        .row { display: flex; justify-content: space-between; gap: 2mm; }
        .row > :last-child { white-space: nowrap; text-align: right; }
        .item { margin-bottom: 2mm; }
        .item-name { font-weight: 700; font-size: 13px; }
        .qty { font-weight: 900; font-size: 14px; margin-right: 1mm; }
        .opts { margin: .5mm 0 0 5mm; font-size: 11px; }
        .opts div::before { content: "- "; }
        .note { margin: 1mm 0 0 5mm; font-weight: 800; }
        .total { font-size: 17px; font-weight: 900; }
        .box { border: 2px solid #000; padding: 1.5mm 2mm; margin-top: 2mm; font-weight: 800; text-align: center; }
        .inverse { background: #000; color: #fff; }
        .section-title { font-weight: 800; text-transform: uppercase; font-size: 11px; margin-bottom: .5mm; }
        .address { font-size: 13px; font-weight: 700; }
    </style>
</head>
<body>
    <div class="center">
        <div class="brand">TAMGELİR</div>
        <div class="restaurant">{{ $order->restaurant?->title }}</div>
        <div class="order-no">#{{ $order->order_number }}</div>
        <div class="muted">
            Sipariş: {{ $order->created_at->format('d.m.Y H:i') }}
            @if ($order->estimated_delivery_time)
                <br>Tahmini teslim: <strong>{{ $order->estimated_delivery_time->format('H:i') }}</strong>
            @endif
        </div>
    </div>

    @if ($order->status === \App\Enums\OrderStatus::Cancelled)
        <div class="box inverse">İPTAL EDİLDİ{{ $order->cancel_reason ? ': '.$order->cancel_reason : '' }}</div>
    @endif

    <hr class="solid">

    @foreach ($order->items as $item)
        <div class="item">
            <div class="row">
                <div class="item-name"><span class="qty">{{ $item->quantity }} x</span> {{ $item->menu_name }}</div>
                <div>{{ $money($item->subtotal) }}</div>
            </div>
            @if ($groups = $item->groupedOptions())
                <div class="opts">
                    @foreach ($groups as $title => $choices)
                        <div>{{ $title }}: {{ collect($choices)->map(fn ($c) => $c['choice'].($c['price'] > 0 ? ' (+'.$money($c['price']).')' : ''))->implode(', ') }}</div>
                    @endforeach
                </div>
            @endif
            @if ($item->item_note)
                <div class="note">** NOT: {{ $item->item_note }} **</div>
            @endif
        </div>
    @endforeach

    <hr>

    <div class="row"><span>Ara toplam</span><span>{{ $money($order->subtotal) }}</span></div>
    @if ((float) $order->discount_amount > 0)
        <div class="row"><span>İndirim{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</span><span>-{{ $money($order->discount_amount) }}</span></div>
        @foreach ($order->campaign_summary ?? [] as $line)
            <div class="row" style="font-size:.9em;padding-left:8px"><span>· {{ $line['label'] }}</span><span>{{ (float) ($line['amount'] ?? 0) > 0 ? '-'.$money($line['amount']) : '' }}</span></div>
        @endforeach
    @endif
    <div class="row"><span>Teslimat ücreti</span><span>{{ $money($order->delivery_fee) }}</span></div>
    @if ((float) $order->tip_amount > 0)
        <div class="row"><span>Bahşiş</span><span>{{ $money($order->tip_amount) }}</span></div>
    @endif
    <div class="row total"><span>TOPLAM</span><span>{{ $money($order->total_price) }}</span></div>

    <hr>

    <div class="row"><strong>Ödeme</strong><span>{{ $order->payment_method }}</span></div>
    <div class="box {{ $order->is_paid ? '' : 'inverse' }}">
        {{ $order->is_paid ? 'ÖDENDİ' : 'ÖDENMEDİ - KAPIDA '.$money($order->total_price).' TAHSİL EDİLECEK' }}
    </div>
    @if ($order->needsPosDevice())
        <div class="box">POS CİHAZINI GÖTÜR</div>
    @endif

    <hr>

    <div class="section-title">Teslimat</div>
    <div class="address">{{ $order->user_full_name }}</div>
    <div class="address">
        @if ($order->address_title)({{ $order->address_title }}) @endif{{ $order->delivery_address }}
    </div>
    <div>{{ $order->neighborhood }}, {{ $order->district }} / {{ $order->city }}</div>
    @if ($order->customer_note)
        <div class="note" style="margin-left:0">Müşteri notu: {{ $order->customer_note }}</div>
    @endif
    @if ($order->internal_restaurant_note)
        <div style="margin-top:1mm">Restoran notu: {{ $order->internal_restaurant_note }}</div>
    @endif

    <hr>

    <div class="center muted">
        Müşteri telefonu gizlidir; arama panelden yapılır.<br>
        Yazdırıldı: {{ now()->format('d.m.Y H:i') }}
    </div>
</body>
</html>
