@php use App\Models\TableOrder; $money = fn ($v) => number_format((float) $v, 2, ',', '.').' ₺'; @endphp
<x-filament-panels::page>
    <div wire:poll.10s class="tg-to">
        <div class="tg-to-board">
            @foreach ($columns as $status => $col)
                <section class="tg-to-col tg-to-col-{{ $status }}">
                    <h3>{{ $col['label'] }} <span>{{ $col['orders']->count() }}</span></h3>
                    @forelse ($col['orders'] as $o)
                        @php $mins = (int) $o->created_at->diffInMinutes(now()); @endphp
                        <article class="tg-to-card {{ $status === TableOrder::NEW && $mins >= 3 ? 'is-late' : '' }}" wire:key="to-{{ $o->token }}">
                            <header>
                                <b class="tg-to-table">{{ $o->table_name }}</b>
                                <span class="tg-to-meta">#{{ $o->number }} · {{ $o->created_at->format('H:i') }} · {{ $mins }} dk</span>
                            </header>
                            @if ($o->customer_name)<div class="tg-to-name">{{ $o->customer_name }}</div>@endif
                            <ul>
                                @foreach ($o->items as $i)
                                    <li><b>{{ $i->quantity }}×</b> {{ $i->name }}@if ($i->options)<span class="tg-to-opts">{{ $i->optionsText() }}</span>@endif</li>
                                @endforeach
                            </ul>
                            @if ($o->note)<p class="tg-to-note">📝 {{ $o->note }}</p>@endif
                            <footer>
                                <span class="tg-to-total">{{ $money($o->total) }}</span>
                                <span class="tg-to-actions">
                                    {{ ($this->cancelAction)(['token' => $o->token]) }}
                                    @if ($status !== TableOrder::NEW)
                                        <x-filament::button size="sm" color="gray" wire:click="back('{{ $o->token }}')">Geri</x-filament::button>
                                    @endif
                                    @if ($status === TableOrder::NEW)
                                        <x-filament::button size="sm" wire:click="accept('{{ $o->token }}')">Onayla</x-filament::button>
                                    @elseif ($status === TableOrder::PREPARING)
                                        <x-filament::button size="sm" color="success" wire:click="ready('{{ $o->token }}')">Hazır</x-filament::button>
                                    @else
                                        <x-filament::button size="sm" color="success" wire:click="served('{{ $o->token }}')">Servis edildi</x-filament::button>
                                    @endif
                                </span>
                            </footer>
                        </article>
                    @empty
                        <p class="tg-to-empty">Sipariş yok</p>
                    @endforelse
                </section>
            @endforeach
        </div>

        <div class="tg-two-col" style="margin-top:20px">
            <x-filament::section heading="Masalar (bugün)" description="Açık ve servis edilmiş siparişlerin toplamı; hesap kapatırken bakın.">
                @if ($byTable->isEmpty())
                    <p style="opacity:.7">Bugün masa siparişi yok.</p>
                @else
                    <table class="tg-table">
                        <thead><tr><th>Masa</th><th>Sipariş</th><th style="text-align:right">Tutar</th></tr></thead>
                        <tbody>
                            @foreach ($byTable as $t)
                                <tr><td><b>{{ $t['name'] }}</b></td><td>{{ $t['count'] }}</td><td style="text-align:right">{{ $money($t['total']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-filament::section>

            <x-filament::section heading="Bugün kapananlar">
                @if ($closed->isEmpty())
                    <p style="opacity:.7">Henüz yok.</p>
                @else
                    <table class="tg-table">
                        <tbody>
                            @foreach ($closed as $o)
                                <tr>
                                    <td>
                                        <b>{{ $o->table_name }}</b> #{{ $o->number }}
                                        @if ($o->status === TableOrder::CANCELLED)
                                            <span style="color:#ef4444;font-size:12px;font-weight:600"> · İptal: {{ $o->cancel_reason }}</span>
                                        @else
                                            <span style="opacity:.7;font-size:12px"> · Servis {{ $o->served_at?->format('H:i') }}</span>
                                        @endif
                                        <br><small style="opacity:.7">{{ $o->items->map(fn ($i) => $i->quantity.'× '.$i->name.($i->options ? ' ('.$i->optionsText().')' : ''))->implode(', ') }}</small>
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;vertical-align:top">
                                        {{ $money($o->total) }}
                                        @if ($o->status === TableOrder::SERVED)
                                            <br><x-filament::link tag="button" wire:click="back('{{ $o->token }}')" size="sm">Geri al</x-filament::link>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
