<x-filament-panels::page>
    <div class="tg-br-grid">
        @foreach ($branches as $branch)
            @php($o = $orders->get($branch->id))
            <div class="tg-br-card {{ $current?->id === $branch->id ? 'is-current' : '' }}">
                <div class="tg-br-head">
                    <b>{{ $branch->title }}</b>
                    @if ($current?->id === $branch->id)
                        <span class="tg-br-tag">Şu an bu şubedesiniz</span>
                    @endif
                </div>
                <div class="tg-br-status {{ $branch->isOpenNow() ? 'is-open' : 'is-closed' }}">● {{ $branch->openStatusLabel() }}</div>
                <div class="tg-br-addr">{{ collect([$branch->address_detail, $districts[$branch->district] ?? null, $cities[$branch->city] ?? null])->filter()->implode(', ') }}</div>
                <div class="tg-br-stats">
                    <span><b>{{ $o->c ?? 0 }}</b> bugün sipariş</span>
                    <span><b>{{ number_format((float) ($o->t ?? 0), 2, ',', '.') }} ₺</b> bugün ciro</span>
                    <span><b>{{ $staff[$branch->id] ?? 0 }}</b> personel</span>
                </div>
                @if ($current?->id !== $branch->id)
                    <form method="POST" action="{{ route('filament.restoran.branch.switch') }}">
                        @csrf
                        <input type="hidden" name="code" value="{{ $branch->slug_unique_code }}">
                        <button type="submit" class="tg-br-btn">Bu şubeye geç</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
    <p class="text-sm text-gray-500 dark:text-gray-400">
        Her şubenin kendi menüsü, fiyatları, kuryeleri, personeli, çalışma saatleri ve sipariş sayfası vardır.
        Personel hesapları açıldıkları şubeye bağlıdır.
    </p>
</x-filament-panels::page>
