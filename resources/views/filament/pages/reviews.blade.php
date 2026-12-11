<x-filament-panels::page>
    <x-filament::tabs>
        <x-filament::tabs.item :active="$filter === 'hepsi'" wire:click="$set('filter', 'hepsi')">Tümü</x-filament::tabs.item>
        <x-filament::tabs.item :active="$filter === 'yanitsiz'" wire:click="$set('filter', 'yanitsiz')" :badge="$pending ?: null">Yanıt bekleyen</x-filament::tabs.item>
    </x-filament::tabs>

    @forelse ($list as $c)
        <x-filament::section :compact="true" wire:key="rv-{{ $c->id }}">
            <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap">
                <div><b>{{ $c->name }}</b> <span style="color:#f59e0b">{{ str_repeat('★', $c->rating) }}{{ str_repeat('☆', 5 - $c->rating) }}</span></div>
                <span class="tg-muted">{{ $c->date }}</span>
            </div>
            <div class="tg-muted" style="font-size:.85rem">{{ $c->scores }}</div>
            @if ($c->text)<p style="margin:.6rem 0">{{ $c->text }}</p>@endif
            @if ($c->products)
                <div class="tg-muted" style="font-size:.85rem">Sipariş edilenler: {{ implode(', ', $c->products) }}</div>
            @endif
            <div style="margin-top:.8rem">
                @if ($c->reply)
                    <div style="padding:.6rem .8rem;background:rgba(0,0,0,.04);border-radius:.5rem"><b>Yanıtınız:</b> {{ $c->reply }}</div>
                @endif
                <textarea wire:model="replies.{{ $c->id }}" rows="2" maxlength="500" placeholder="{{ $c->reply ? 'Yanıtı düzenle (boş bırakırsan kaldırılır)' : 'Yanıt yaz…' }}"
                          style="width:100%;margin-top:.5rem;border:1px solid rgba(0,0,0,.2);border-radius:.5rem;padding:.5rem"></textarea>
                <x-filament::button size="sm" style="margin-top:.4rem" wire:click="saveReply({{ $c->id }})">{{ $c->reply ? 'Güncelle' : 'Yanıtla' }}</x-filament::button>
            </div>
        </x-filament::section>
    @empty
        <x-filament::section><p class="tg-muted" style="text-align:center;padding:1.5rem">Henüz yorum yok.</p></x-filament::section>
    @endforelse
    <p class="tg-muted" style="font-size:.8rem">Müşterilerin iletişim bilgileri gizlidir; yalnızca yorumda seçtikleri görünen ad ve sipariş ettikleri ürünler gösterilir.</p>
</x-filament-panels::page>
