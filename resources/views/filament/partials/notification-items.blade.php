{{-- Zil menüsündeki bildirim satırları (feed JSON'u da bunu döndürür) --}}
@forelse ($items as $n)
    <{{ $n['url'] ? 'a href='.e($n['url']) : 'div' }} class="tgn-item {{ $n['unread'] ? 'is-unread' : '' }}" data-key="{{ $n['key'] }}">
        <span class="tgn-ico tgn-{{ $n['tone'] }}" aria-hidden="true">{{ $n['icon'] }}</span>
        <span class="tgn-body">
            <b>{{ $n['title'] }}</b>
            @if ($n['text'] !== '')<span>{{ $n['text'] }}</span>@endif
            <small>{{ $n['ago'] }}</small>
        </span>
    </{{ $n['url'] ? 'a' : 'div' }}>
@empty
    <p class="tgn-empty">Henüz bildirim yok.</p>
@endforelse
