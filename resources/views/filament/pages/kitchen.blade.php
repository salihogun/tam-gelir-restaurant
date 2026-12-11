@php
    $cols = $mode === 'arsiv'
        ? ['arsiv' => 'Hazırlanan siparişler (bugün)']
        : ['bekliyor' => 'Bekliyor', 'hazirlaniyor' => 'Hazırlanıyor', 'hazir' => 'Hazır'];
    $selectedNames = $sections->whereIn('slug_unique_code', $stations)->pluck('title_name');
@endphp
<div class="kds" wire:poll.10s :style="`--kds-font: ${size}px`"
     data-alert-codes="{{ $alertCodes }}"
     x-data="tgKds()" x-init="init()">

    {{-- Üst çubuk --}}
    <header class="kds-top">
        <div class="kds-brand">
            <img src="{{ asset('assets/img/brand/icon.svg') }}" alt="">
            <b>Mutfak</b>
            <span class="kds-clock" x-text="clock"></span>
        </div>

        <nav class="kds-modes">
            <button type="button" wire:click="setMode('aktif')" @class(['on' => $mode === 'aktif'])>Aktif</button>
            <button type="button" wire:click="setMode('arsiv')" @class(['on' => $mode === 'arsiv'])>Arşiv</button>
        </nav>

        @if ($pendingCount)
            <div class="kds-pending">🔔 {{ $pendingCount }} yeni sipariş onay bekliyor</div>
        @endif
        @if ($tablePendingCount)
            <div class="kds-pending">🍽 {{ $tablePendingCount }} masa siparişi onay bekliyor</div>
        @endif

        <div class="kds-tools">
            <button type="button" @click="stationsOpen = !stationsOpen" :class="{on: stationsOpen}">
                İstasyon: {{ $selectedNames->isEmpty() ? 'Tümü' : $selectedNames->implode(', ') }}
            </button>
            <div class="kds-zoom">
                <button type="button" @click="zoom(-1)" aria-label="Yazıyı küçült">A−</button>
                <button type="button" @click="zoom(1)" aria-label="Yazıyı büyüt">A+</button>
            </div>
            <button type="button" @click="toggleSound()" :class="{on: sound}" x-text="sound ? '🔊 Ses açık' : '🔇 Ses kapalı'"></button>
            <button type="button" @click="toggleFullscreen()" x-text="full ? 'Tam ekrandan çık' : '⛶ Tam ekran'"></button>
        </div>
    </header>

    {{-- İstasyon seçimi: bu ekran hangi menü bölümlerini gösterecek --}}
    <div class="kds-stations" x-show="stationsOpen" x-cloak>
        <span>Bu ekranda gösterilecek bölümler:</span>
        <button type="button" wire:click="clearStations" @class(['on' => $stations === []])>Tümü</button>
        @foreach ($sections as $section)
            <button type="button" wire:click="toggleStation('{{ $section->slug_unique_code }}')"
                    @class(['on' => in_array($section->slug_unique_code, $stations, true)])>{{ $section->title_name }}</button>
        @endforeach
    </div>

    {{-- Sütunlar --}}
    <main @class(['kds-board', 'is-archive' => $mode === 'arsiv'])>
        @foreach ($cols as $key => $label)
            @php $list = $columns->get($key, collect()); @endphp
            <section class="kds-col kds-col-{{ $key }}">
                <h2>{{ $label }} <span>{{ $list->count() }}</span></h2>

                <div class="kds-cards">
                    @forelse ($list as $card)
                        @if ($card['type'] === 'table')
                            @include('filament.pages.partials.kds-table-card')
                            @continue
                        @endif
                        @php $o = $card['order']; @endphp
                        <article wire:key="k-{{ $o->unique_code }}" class="kds-card u-{{ $card['urgency'] }} c-{{ $key }}">
                            <header>
                                <b>#{{ $o->order_number }}</b>
                                <span class="kds-time">
                                    @if ($key === 'arsiv')
                                        Hazır {{ $o->prepared_at?->format('H:i') }}
                                    @else
                                        {{ $card['minutes'] }} dk
                                    @endif
                                </span>
                            </header>
                            <div class="kds-meta">
                                {{ $o->created_at->format('H:i') }}
                                @if ($o->estimated_delivery_time) · Teslim {{ $o->estimated_delivery_time->format('H:i') }} @endif
                                @if ($card['urgency'] === 'late' && $key !== 'arsiv') <em>GECİKTİ</em> @endif
                            </div>

                            <ul class="kds-items">
                                @foreach ($card['items'] as $row)
                                    @php $item = $row['item']; @endphp
                                    <li x-data="{done: localStorage.getItem('kds:{{ $o->unique_code }}:{{ $item->id }}') === '1'}"
                                        @click="done = !done; localStorage.setItem('kds:{{ $o->unique_code }}:{{ $item->id }}', done ? '1' : '0')"
                                        :class="{done}">
                                        <div class="kds-item-name"><b>{{ $item->quantity }}×</b> {{ $item->menu_name }}@if ($row['section'] && $stations === []) <small class="kds-station">{{ $row['section'] }}</small>@endif</div>
                                        @if ($groups = $item->groupedOptions())
                                            <div class="kds-opt">
                                                @foreach ($groups as $title => $choices)
                                                    <span class="kds-opt-g"><span>{{ $title }}:</span> {{ collect($choices)->pluck('choice')->implode(', ') }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                        @if ($item->item_note)
                                            <div class="kds-note">✎ {{ $item->item_note }}</div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            @if ($card['others'] > 0)
                                <div class="kds-others">+{{ $card['others'] }} ürün diğer istasyonda</div>
                            @endif
                            @if ($o->customer_note)
                                <div class="kds-cnote">Müşteri: {{ $o->customer_note }}</div>
                            @endif
                            @if ($o->internal_restaurant_note)
                                <div class="kds-cnote">Restoran: {{ $o->internal_restaurant_note }}</div>
                            @endif

                            <footer>
                                @switch($key)
                                    @case('bekliyor')
                                        <button type="button" class="b-start" wire:click="start('{{ $o->unique_code }}')" wire:loading.attr="disabled">Hazırlamaya başla</button>
                                        @break
                                    @case('hazirlaniyor')
                                        <button type="button" class="b-ready" wire:click="ready('{{ $o->unique_code }}')" wire:loading.attr="disabled">Hazır ✓</button>
                                        @break
                                    @case('hazir')
                                        <div class="kds-courier">{{ $o->courier ? '🛵 '.$o->courier->fullName() : 'Kurye atanmadı' }}</div>
                                        <div class="kds-row">
                                            <button type="button" class="b-undo" x-data="tgTwoTap(() => $wire.undoReady('{{ $o->unique_code }}'))" @click="tap()" :class="{armed}" x-text="armed ? 'Emin misin?' : 'Geri al'">Geri al</button>
                                            <button type="button" class="b-hand" x-data="tgTwoTap(() => $wire.handOver('{{ $o->unique_code }}'))" @click="tap()" :class="{armed}" x-text="armed ? 'Onaylamak için tekrar dokun' : 'Kuryeye verildi'">Kuryeye verildi</button>
                                        </div>
                                        @break
                                    @default
                                        <div class="kds-courier">{{ $o->status->getLabel() }}@if ($o->courier) · 🛵 {{ $o->courier->fullName() }}@endif</div>
                                @endswitch
                            </footer>
                        </article>
                    @empty
                        <div class="kds-empty">—</div>
                    @endforelse
                </div>
            </section>
        @endforeach
    </main>
</div>

@script
<script>
    // Tarayıcının onay penceresi tam ekrandan çıkarır; onun yerine "iki kez dokun" onayı.
    Alpine.data('tgTwoTap', (run) => ({
        armed: false, timer: null,
        tap() {
            if (!this.armed) {
                this.armed = true;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => { this.armed = false; }, 3000);
                return;
            }
            clearTimeout(this.timer);
            this.armed = false;
            run();
        },
    }));

    Alpine.data('tgKds', () => ({
        clock: '', sound: localStorage.getItem('kds-sound') === '1',
        size: parseInt(localStorage.getItem('kds-size') || '14', 10), full: false, stationsOpen: false,
        seen: null, audio: null,
        init() {
            const tick = () => { this.clock = new Date().toLocaleTimeString('tr-TR', {hour: '2-digit', minute: '2-digit'}); };
            tick(); setInterval(tick, 10000);
            document.addEventListener('fullscreenchange', () => { this.full = !!document.fullscreenElement; });
            // Ses için tarayıcı bir dokunuş ister; ilk dokunuşta ses motoru açılır.
            document.addEventListener('pointerdown', () => this.unlock(), {once: true});
            // İstasyon seçimi bu cihazda saklanır: ekran menüden yeniden açılsa da aynı bölümler gelir.
            const saved = JSON.parse(localStorage.getItem('kds-stations') || '[]');
            if (!$wire.stations.length && saved.length) { $wire.set('stations', saved); }
            $wire.$watch('stations', v => localStorage.setItem('kds-stations', JSON.stringify(v || [])));
            this.check();
            new MutationObserver(() => this.check()).observe(this.$root, {attributes: true, attributeFilter: ['data-alert-codes']});
        },
        unlock() {
            if (!this.audio) { this.audio = new (window.AudioContext || window.webkitAudioContext)(); }
            if (this.audio.state === 'suspended') { this.audio.resume(); }
        },
        check() {
            const codes = (this.$root.dataset.alertCodes || '').split(',').filter(Boolean);
            if (this.seen === null) { this.seen = new Set(codes); return; }
            const fresh = codes.filter(c => !this.seen.has(c));
            codes.forEach(c => this.seen.add(c));
            if (fresh.length && this.sound) { this.beep(); }
        },
        beep() {
            this.unlock();
            const ctx = this.audio, t = ctx.currentTime;
            [0, 0.35, 0.7].forEach((d, i) => {
                const o = ctx.createOscillator(), g = ctx.createGain();
                o.type = 'sine'; o.frequency.value = i === 2 ? 1175 : 880;
                g.gain.setValueAtTime(0.0001, t + d);
                g.gain.exponentialRampToValueAtTime(0.5, t + d + 0.02);
                g.gain.exponentialRampToValueAtTime(0.0001, t + d + 0.3);
                o.connect(g).connect(ctx.destination); o.start(t + d); o.stop(t + d + 0.32);
            });
        },
        // Yazı boyutu bu cihazda saklanır (ekran boyutuna göre ayarlanır).
        zoom(step) {
            this.size = Math.min(22, Math.max(11, this.size + step));
            localStorage.setItem('kds-size', this.size);
        },
        toggleSound() {
            this.sound = !this.sound;
            localStorage.setItem('kds-sound', this.sound ? '1' : '0');
            if (this.sound) { this.beep(); }
        },
        toggleFullscreen() {
            document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen();
        },
    }));
</script>
@endscript
