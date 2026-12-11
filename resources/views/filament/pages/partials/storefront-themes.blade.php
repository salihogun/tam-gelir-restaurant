{{-- Tema kartları: küçük renk taslağı + yeni sekmede önizleme. --}}
<div class="tg-sf-themes">
    @foreach ($themes as $theme)
        @php($p = $theme->preview ?? [])
        <div class="tg-sf-card">
            <div class="tg-sf-mock" style="--bg: {{ $p['bg'] ?? '#fff' }}; --sf: {{ $p['surface'] ?? '#fff' }}; --tx: {{ $p['text'] ?? '#222' }}; --ac: {{ $theme->default_accent }}">
                <div class="tg-sf-mock-hero"></div>
                <div class="tg-sf-mock-body tg-sf-{{ $theme->layout }}">
                    <i></i><i></i><i></i><i></i>
                </div>
            </div>
            <div class="tg-sf-meta">
                <b>{{ $theme->name }}</b>
                @if ($theme->isExclusive())
                    <span class="tg-sf-excl">Size özel</span>
                @endif
            </div>
            <a href="{{ $base }}?tema={{ urlencode($theme->key) }}" target="_blank" rel="noopener" class="tg-sf-preview">Önizle ↗</a>
        </div>
    @endforeach
</div>
