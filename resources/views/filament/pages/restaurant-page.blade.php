<x-filament-panels::page>
    <div class="tg-two-col">
        <x-filament::section heading="Masa menüsü QR" description="Restoranda masalara koyulur. Müşteri salon fiyatlarıyla görsel menüyü görür; siparişi garsona verir.">
            <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap">
                <div style="width:180px;height:180px;background:#fff;border-radius:12px;padding:6px;flex-shrink:0">{!! $tableSvg !!}</div>
                <div style="display:flex;flex-direction:column;gap:8px">
                    <x-filament::button icon="heroicon-o-arrow-down-tray" wire:click="downloadPng('table')">PNG indir</x-filament::button>
                    <x-filament::button color="gray" icon="heroicon-o-arrow-down-tray" wire:click="downloadSvg('table')">SVG indir (matbaa)</x-filament::button>
                    <x-filament::button color="gray" icon="heroicon-o-printer" tag="a" :href="route('filament.restoran.restaurant.table-card', ['tur' => 'masa'])" target="_blank">Masa kartı yazdır</x-filament::button>
                </div>
            </div>
            <div style="margin-top:14px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;font-size:14px">
                @if ($tableMenu->table_menu_enabled)
                    <x-filament::badge color="success">Yayında</x-filament::badge>
                @else
                    <x-filament::badge color="warning">Yayında değil</x-filament::badge>
                @endif
                <span style="opacity:.8">{{ $tableItemCount }} ürün</span>
                <x-filament::link :href="\App\Filament\Resources\TableMenu\TableMenuItemResource::getUrl()" icon="heroicon-o-pencil-square">Ürün ve fiyatları düzenle</x-filament::link>
                <x-filament::link :href="$tableUrl" target="_blank" icon="heroicon-o-arrow-top-right-on-square">Menüyü aç</x-filament::link>
            </div>
            <p style="margin-top:12px;font-size:13px;opacity:.85;line-height:1.5">
                Bu QR yalnızca menüyü gösterir.
                @if ($tableMenu->table_ordering_enabled)
                    <b>Masadan sipariş için</b> her masaya kendi QR kartını koyun:
                @else
                    Masadan sipariş almak isterseniz her masaya özel QR kartı yazdırabilirsiniz:
                @endif
                <x-filament::link :href="\App\Filament\Resources\TableMenu\RestaurantTableResource::getUrl()">Masalar ve QR</x-filament::link>
            </p>
        </x-filament::section>

        <x-filament::section heading="Online sipariş QR" description="Paket poşetine, vitrine, Instagram profiline: müşteri yalnızca senin menünden eve sipariş verir.">
            <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap">
                <div style="width:180px;height:180px;background:#fff;border-radius:12px;padding:6px;flex-shrink:0">{!! $svg !!}</div>
                <div style="display:flex;flex-direction:column;gap:8px">
                    <x-filament::button icon="heroicon-o-arrow-down-tray" wire:click="downloadPng('order')">PNG indir</x-filament::button>
                    <x-filament::button color="gray" icon="heroicon-o-arrow-down-tray" wire:click="downloadSvg('order')">SVG indir (matbaa)</x-filament::button>
                    <x-filament::button color="gray" icon="heroicon-o-printer" tag="a" :href="route('filament.restoran.restaurant.table-card')" target="_blank">Kart yazdır</x-filament::button>
                </div>
            </div>
            <div x-data="{ copied: false }" style="margin-top:14px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <code style="padding:6px 10px;border-radius:8px;background:rgba(127,127,127,.12);font-size:13px;word-break:break-all">{{ $url }}</code>
                <x-filament::button size="sm" color="gray" icon="heroicon-o-clipboard"
                    x-on:click="navigator.clipboard.writeText(@js($url)); copied = true; setTimeout(() => copied = false, 2000)">
                    <span x-text="copied ? 'Kopyalandı' : 'Kopyala'">Kopyala</span>
                </x-filament::button>
                <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-top-right-on-square" tag="a" :href="$url" target="_blank">Sayfayı aç</x-filament::button>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
