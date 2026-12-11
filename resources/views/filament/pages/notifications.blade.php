<x-filament-panels::page>
    <div class="tgn-page">
        @forelse ($groups as $label => $items)
            <section class="tgn-day">
                <h2>{{ $label }}</h2>
                <div class="tgn-day-list">
                    @foreach ($items as $n)
                        <{{ $n['url'] ? 'a href='.e($n['url']) : 'div' }} class="tgn-item {{ $n['unread'] ? 'is-unread' : '' }}">
                            <span class="tgn-ico tgn-{{ $n['tone'] }}" aria-hidden="true">{{ $n['icon'] }}</span>
                            <span class="tgn-body">
                                <b>{{ $n['title'] }}</b>
                                @if ($n['text'] !== '')<span>{{ $n['text'] }}</span>@endif
                            </span>
                            <time class="tgn-time">{{ $n['at'] }}</time>
                        </{{ $n['url'] ? 'a' : 'div' }}>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="tgn-page-empty">
                <span aria-hidden="true">🔔</span>
                <p>Son 30 günde bildirim yok.</p>
            </div>
        @endforelse
    </div>
</x-filament-panels::page>
