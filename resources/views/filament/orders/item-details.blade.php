@php
    /** @var \App\Models\OrderItem $item */
    $groups = $item->groupedOptions();
    $money = fn (float $v): string => number_format($v, 2, ',', '.').' ₺';
@endphp

@if ($groups || $item->item_note)
    <div class="tg-order-item">
        @if ($groups)
            <dl class="tg-order-item__options">
                @foreach ($groups as $title => $choices)
                    <div class="tg-order-item__row">
                        <dt>{{ $title }}</dt>
                        <dd>
                            @foreach ($choices as $choice)
                                <span class="tg-order-item__choice">
                                    {{ $choice['choice'] }}
                                    @if ($choice['price'] > 0)
                                        <small>+{{ $money($choice['price']) }}</small>
                                    @endif
                                </span>
                            @endforeach
                        </dd>
                    </div>
                @endforeach
            </dl>
        @endif

        @if ($item->item_note)
            <p class="tg-order-item__note">
                <strong>Not:</strong> {{ $item->item_note }}
            </p>
        @endif
    </div>
@endif
