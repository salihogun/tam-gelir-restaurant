<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>QR kart · {{ $restaurant->title }}</title>
    <style>
        @page { size: A6; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #1f1f1f; background: #f2f2f2; }
        .bar { text-align: center; padding: 12px; font-size: 14px; }
        .bar button { font: inherit; padding: 8px 18px; border-radius: 8px; border: 0; background: #ff0018; color: #fff; cursor: pointer; }
        .card { width: 105mm; height: 148mm; margin: 0 auto 20px; background: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 9mm; gap: 3mm; break-after: page; page-break-after: always; }
        .card:last-child { break-after: auto; page-break-after: auto; }
        h1 { font-size: 19pt; margin: 0; line-height: 1.15; }
        .table { font-size: 26pt; font-weight: 800; margin: 0; letter-spacing: .5px; }
        .lead { font-size: 12.5pt; margin: 0; font-weight: 600; }
        .qr { width: 58mm; height: 58mm; }
        .qr svg { width: 100%; height: 100%; }
        .steps { font-size: 9.5pt; color: #555; margin: 0; }
        .warn { font-size: 9pt; color: #b00010; font-weight: 600; margin: 0; padding: 2mm 3mm; border: 1px dashed #e7a0a8; border-radius: 2mm; }
        .url { font-size: 7.5pt; color: #999; word-break: break-all; }
        @media print { body { background: #fff; } .bar { display: none; } .card { margin: 0; } }
    </style>
</head>
<body>
    <div class="bar"><button onclick="window.print()">Yazdır</button> &nbsp; {{ count($cards) }} kart · A6 (A4'e 4 adet sığar)</div>
    @foreach ($cards as $card)
        <div class="card">
            <h1>{{ $restaurant->title }}</h1>
            @if ($card['table'])
                <p class="table">{{ $card['table'] }}</p>
            @endif
            <p class="lead">
                @if ($card['kind'] === 'order') Kameranı tut, menüden sipariş ver
                @elseif ($card['ordering']) Menü ve masadan sipariş için kameranı tut
                @else Menümüz için kameranı tut
                @endif
            </p>
            <div class="qr">{!! $card['svg'] !!}</div>
            @if ($card['table'] && $card['ordering'])
                <p class="steps">QR kodu okut · ürünleri seç · siparişin bu masaya gelsin</p>
                <p class="warn">Hangi masadaysan o masanın QR kodunu okut. Siparişin bu karttaki masaya gelir.</p>
            @elseif ($card['kind'] === 'table')
                <p class="steps">QR kodu telefonunun kamerasıyla okut · menüye göz at · siparişini garsonumuza söyle</p>
            @else
                <p class="steps">QR kodu telefonunun kamerasıyla okut · ürünleri seç · siparişini ver</p>
            @endif
            <div class="url">{{ $card['url'] }}</div>
        </div>
    @endforeach
</body>
</html>
