<x-filament-panels::page>
    <div class="tg-cs-grid">
        @foreach ($items as $s)
            <div class="tg-cs-card">
                <span class="tg-cs-type">{{ \App\Models\Campaign::TYPES[$s['data']['type']] ?? '' }}</span>
                <b>{{ $s['title'] }}</b>
                <p>{{ $s['why'] }}</p>
                <x-filament::button size="sm" color="gray" icon="heroicon-o-plus" wire:click="createDraft('{{ $s['key'] }}')" wire:loading.attr="disabled">
                    Taslak oluştur
                </x-filament::button>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
