{{-- Cihaza özel ayar: sunucuya değil bu tarayıcıya kaydedilir. --}}
<div x-data="{ on: window.tgPrinterDevice ? window.tgPrinterDevice.get() : false }" class="tg-printer-device">
    <label style="display:flex;gap:.6rem;align-items:flex-start;cursor:pointer">
        <input type="checkbox" x-model="on" @change="window.tgPrinterDevice && window.tgPrinterDevice.set(on)" style="margin-top:.2rem">
        <span>
            <b>Fiş yazıcısı bu bilgisayara bağlı</b><br>
            <small style="opacity:.75">Otomatik fişler yalnızca bu işaretli bilgisayardan basılır (aynı fiş iki kez çıkmaz).
                Yazdırma penceresi çıkmadan basması için Chrome'u <code>--kiosk-printing</code> ile açın ve termal yazıcıyı varsayılan yapın.</small>
        </span>
    </label>
    <div x-show="on" style="margin-top:.6rem">
        <button type="button" class="fi-btn" style="padding:.4rem .8rem;border-radius:.5rem;border:1px solid rgba(127,127,127,.4)"
                @click="window.tgPrintReceipt && window.tgPrintReceipt('{{ route('filament.restoran.receipt.test') }}')">Deneme fişi yazdır</button>
    </div>
</div>
