<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Deneme fişi</title>
    <style>
        @page { size: {{ $paperWidth }} auto; margin: 0; }
        body { width: {{ $paperWidth }}; margin: 0; padding: 4mm; box-sizing: border-box; font: 12px/1.4 monospace; color: #000; }
        h1 { font-size: 16px; text-align: center; margin: 0 0 4px; }
        hr { border: 0; border-top: 1px dashed #000; }
        p { text-align: center; margin: 2px 0; }
    </style>
</head>
<body>
    <h1>{{ $restaurant }}</h1>
    <hr>
    <p><b>DENEME FİŞİ</b></p>
    <p>{{ now()->format('d.m.Y H:i') }}</p>
    <p>Yazıcı çalışıyor ✓</p>
    <hr>
    <p>TamGelir</p>
</body>
</html>
