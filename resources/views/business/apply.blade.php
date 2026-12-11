@php
    use App\Models\BusinessApplication;
    $type = old('business_type', request('tip') === 'magaza' ? 'store' : 'restaurant');
    $err = fn (string $name) => $errors->has($name) ? 'has-error' : '';
    $entryFee = \App\Support\Membership::money($membership->entry_fee);
    $monthlyFee = \App\Support\Membership::money($membership->monthly_fee);
    $vipOpen = $vipRemaining > 0;
    $cuisineEmoji = [
        'kebap-turk-mutfagi' => '🍢', 'pizza-italyan' => '🍕', 'burger' => '🍔', 'doner' => '🥙', 'sokak-lezzetleri' => '🌯',
        'tatli-pastane' => '🍰', 'uzak-dogu-sushi' => '🍣', 'deniz-urunleri' => '🐟', 'ev-yemekleri' => '🍲',
        'kahvalti' => '🍳', 'cig-kofte' => '🌮', 'kahve-icecek' => '☕',
    ];
    $storeEmoji = [
        'market' => '🛒', 'bakkal' => '🏪', 'sarkuteri' => '🧀', 'manav' => '🥕', 'kasap' => '🥩', 'firin' => '🥖',
        'kuruyemis' => '🥜', 'su' => '💧', 'pet' => '🐾', 'cicek' => '💐', 'kozmetik' => '💄', 'eczane' => '💊',
        'kirtasiye' => '✏️', 'elektronik' => '🔌', 'diger' => '🏬',
    ];
@endphp
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kayıt ol · TamGelir İşletme</title>
    <link rel="canonical" href="{{ route('partner.register') }}">
    <meta name="description" content="Restoranını ya da mağazanı komisyonsuz TamGelir'e ekle. Başvurunu yap, onaydan sonra işletme panelin açılsın.">
    <meta name="theme-color" content="#0077B6">
    <link rel="icon" href="{{ asset('assets/img/brand/icon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/css/business-apply.css') }}?v=4">
</head>
<body>
<header class="ba-top">
    <div class="ba-wrap ba-top-in">
        <a href="{{ route('partner.home') }}" class="ba-logo"><img src="{{ asset('assets/img/brand/logo-restoran.svg') }}" alt="TamGelir Restoran" height="36"></a>
        <a href="{{ route('filament.restoran.auth.login') }}" class="ba-login">Zaten üye misin? <b>Giriş yap</b></a>
    </div>
</header>

<main class="ba-wrap ba-main">
    @if (session('tg_applied'))
        <section class="ba-card ba-done">
            <span class="ba-done-ico" aria-hidden="true">✅</span>
            <h1>Başvurun alındı</h1>
            <p><b>{{ session('tg_applied') }}</b> için başvurunu aldık. Ekibimiz bilgileri inceleyip en kısa sürede seninle iletişime geçecek. Onaylandığında giriş bilgilerin e-posta adresine gönderilir.</p>
            <a href="{{ route('partner.home') }}" class="ba-btn">Ana sayfaya dön</a>
        </section>
    @else
        <div class="ba-intro">
            <p class="ba-kicker">Komisyonsuz satış</p>
            <h1>İşletmeni TamGelir'e ekle</h1>
            <p>Formu doldur, başvurunu inceleyelim. Onaydan sonra işletme panelin açılır; menünü ve teslimat ayarlarını kendin yönetirsin.</p>
            <ul class="ba-perks">
                <li><span aria-hidden="true">💸</span> Sipariş başına komisyon yok</li>
                <li><span aria-hidden="true">🛵</span> Kendi kuryen ya da dış kurye</li>
                <li><span aria-hidden="true">📊</span> Sipariş, mutfak ve rapor ekranları</li>
            </ul>
        </div>

        <form method="POST" action="{{ route('partner.register.store') }}" class="ba-card ba-form" novalidate data-biz-form>
            @csrf
            @if ($errors->any())
                <div class="ba-alert" role="alert">Bazı alanlar eksik ya da hatalı; aşağıda işaretlendi.</div>
            @endif

            <h2><span class="ba-step">1</span> İşletme</h2>
            <div class="ba-field {{ $err('sign_name') }}">
                <label for="biz-sign">Tabela adı</label>
                <input id="biz-sign" name="sign_name" value="{{ old('sign_name') }}" maxlength="120" required placeholder="Örn. Lezzet Kebap Salonu">
                @error('sign_name')<p class="ba-error">{{ $message }}</p>@enderror
            </div>
            <fieldset class="ba-field ba-choice-set {{ $err('business_type') }}">
                <legend>İş tipi</legend>
                <div class="ba-types">
                    @foreach (BusinessApplication::TYPES as $key => $label)
                        <label class="ba-type">
                            <input type="radio" name="business_type" value="{{ $key }}" @checked($type === $key) required data-biz-type>
                            <span class="ba-type-box">
                                <span class="ba-type-ico" aria-hidden="true">{{ $key === 'restaurant' ? '🍽️' : '🛒' }}</span>
                                <span class="ba-type-text"><b>{{ $label }}</b><small>{{ $key === 'restaurant' ? 'Yemek siparişi, paket servis' : 'Market, bakkal, fırın ve benzeri' }}</small></span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('business_type')<p class="ba-error">{{ $message }}</p>@enderror
            </fieldset>
            <fieldset class="ba-field ba-choice-set {{ $err('cuisine_id') }}" data-biz-for="restaurant" @if ($type !== 'restaurant') hidden @endif>
                <legend>Mutfak türü</legend>
                <div class="ba-chips">
                    @foreach ($cuisines as $c)
                        <label class="ba-chip">
                            <input type="radio" name="cuisine_id" value="{{ $c->id }}" @checked((string) old('cuisine_id') === (string) $c->id)>
                            <span><i aria-hidden="true">{{ $cuisineEmoji[$c->slug] ?? '🍽️' }}</i>{{ $c->name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('cuisine_id')<p class="ba-error">{{ $message }}</p>@enderror
            </fieldset>
            <fieldset class="ba-field ba-choice-set {{ $err('store_type') }}" data-biz-for="store" @if ($type !== 'store') hidden @endif>
                <legend>İşletme türü</legend>
                <div class="ba-chips">
                    @foreach (BusinessApplication::STORE_TYPES as $key => $label)
                        <label class="ba-chip">
                            <input type="radio" name="store_type" value="{{ $key }}" @checked(old('store_type') === $key)>
                            <span><i aria-hidden="true">{{ $storeEmoji[$key] ?? '🏪' }}</i>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('store_type')<p class="ba-error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="ba-row">
                <div class="ba-field {{ $err('branch_count') }}">
                    <label for="biz-branches">Şube sayısı</label>
                    <input id="biz-branches" type="number" name="branch_count" value="{{ old('branch_count', 1) }}" min="1" max="500" inputmode="numeric" required>
                    @error('branch_count')<p class="ba-error">{{ $message }}</p>@enderror
                </div>
            <div class="ba-field {{ $err('product_count') }}">
                <label for="biz-products">Toplam ürün sayısı</label>
                <input id="biz-products" type="number" name="product_count" value="{{ old('product_count') }}" min="1" max="100000" inputmode="numeric" required placeholder="Örn. 45">
                <p class="ba-hint" data-biz-for="restaurant" @if ($type !== 'restaurant') hidden @endif>Menünde satışa sunacağın yaklaşık ürün sayısı.</p>
                <p class="ba-hint" data-biz-for="store" @if ($type !== 'store') hidden @endif>Mağazanda satışa sunacağın yaklaşık ürün çeşidi sayısı.</p>
                @error('product_count')<p class="ba-error">{{ $message }}</p>@enderror
            </div>
            </div>
            <div class="ba-row">
                <div class="ba-field {{ $err('city_id') }}">
                    <label for="biz-city">İl</label>
                    <span class="ba-select"><select id="biz-city" name="city_id" required data-biz-city>
                        <option value="">Seç…</option>
                        @foreach ($cities as $c)
                            <option value="{{ $c->id }}" @selected((string) old('city_id') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select></span>
                    @error('city_id')<p class="ba-error">{{ $message }}</p>@enderror
                </div>
                <div class="ba-field {{ $err('district_id') }}">
                    <label for="biz-district">İlçe</label>
                    <span class="ba-select"><select id="biz-district" name="district_id" required data-biz-district>
                        <option value="">Önce il seç</option>
                        @foreach ($districts as $d)
                            <option value="{{ $d->id }}" data-city="{{ $d->city_id }}" @selected((string) old('district_id') === (string) $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select></span>
                    @error('district_id')<p class="ba-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <h2><span class="ba-step">2</span> İşletme sahibi ve iletişim</h2>
            <div class="ba-row">
                <div class="ba-field {{ $err('owner_name') }}">
                    <label for="biz-name">İşletme sahibinin adı</label>
                    <input id="biz-name" name="owner_name" value="{{ old('owner_name') }}" autocomplete="given-name" maxlength="60" required>
                    @error('owner_name')<p class="ba-error">{{ $message }}</p>@enderror
                </div>
                <div class="ba-field {{ $err('owner_surname') }}">
                    <label for="biz-surname">İşletme sahibinin soyadı</label>
                    <input id="biz-surname" name="owner_surname" value="{{ old('owner_surname') }}" autocomplete="family-name" maxlength="60" required>
                    @error('owner_surname')<p class="ba-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="ba-row">
                <div class="ba-field {{ $err('email') }}">
                    <label for="biz-email">E-posta</label>
                    <input id="biz-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="120" required>
                    @error('email')<p class="ba-error">{{ $message }}</p>@enderror
                </div>
                <div class="ba-field {{ $err('phone') }}">
                    <label for="biz-phone">Telefon</label>
                    <input id="biz-phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="05XX XXX XX XX" autocomplete="tel" inputmode="tel" required>
                    @error('phone')<p class="ba-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="ba-hint ba-hint-block">Onaydan sonra işletme paneline bu e-posta ile giriş yapacaksın.</p>

            <h2><span class="ba-step">3</span> Üyelik</h2>
            @if ($vipOpen)
                <label class="ba-vip">
                    <input type="checkbox" name="wants_vip" value="1" @checked($errors->any() ? old('wants_vip') : true)>
                    <span class="ba-vip-body">
                        <span class="ba-vip-tag">Lansmana özel</span>
                        <b>Ücretsiz VIP üyelik istiyorum</b>
                        <span>Giriş ücreti yok, aylık abonelik yok ({{ \App\Support\Membership::vipDurationText() }}). Lansmana özel, sınırlı sayıda işletmeye.</span>
                    </span>
                </label>
            @endif
            <div class="ba-plan">
                <b>{{ $vipOpen ? 'VIP kontenjanı dolarsa: Standart üyelik' : 'Standart üyelik' }}</b>
                <span>Tek seferlik giriş ücreti {{ $entryFee ?? '(lansmandan sonra açıklanacak)' }} · aylık abonelik {{ $monthlyFee ? $monthlyFee.' / ay' : '(lansmandan sonra açıklanacak)' }}. Sipariş başına komisyon yok.</span>
            </div>
            <p class="ba-hint ba-hint-block">Başvuru ücretsizdir. Üyelik türün başvurun onaylanırken kesinleşir ve sana e-postayla bildirilir.</p>

            <label class="ba-check {{ $err('terms') }}"><input type="checkbox" name="terms" value="1" @checked(old('terms')) required> <span>İşletme ortaklığı koşullarını kabul ediyorum; <a href="#aydinlatma-metni">Üye İşyeri Aydınlatma Metni</a>'ni okudum.</span></label>
            @error('terms')<p class="ba-error">{{ $message }}</p>@enderror

            <button type="submit" class="ba-btn ba-btn-block">Başvuruyu gönder</button>
        </form>
    @endif

    @include('business.merchant-disclosure')
</main>

<footer class="ba-foot">
    <div class="ba-wrap">© {{ date('Y') }} TamGelir · <a href="{{ config('panels.site_url') }}">tamgelir.com</a></div>
</footer>

<script>
(function () {
    var form = document.querySelector('[data-biz-form]');
    if (!form) return;
    var types = form.querySelectorAll('[data-biz-type]');
    var current = function () { var c = form.querySelector('[data-biz-type]:checked'); return c ? c.value : ''; };
    var city = form.querySelector('[data-biz-city]');
    var district = form.querySelector('[data-biz-district]');
    var syncType = function () {
        form.querySelectorAll('[data-biz-for]').forEach(function (el) {
            el.hidden = el.dataset.bizFor !== current();
        });
    };
    var syncCity = function () {
        var any = false;
        Array.prototype.forEach.call(district.options, function (o) {
            if (!o.dataset.city) { o.textContent = city.value ? 'Seç…' : 'Önce il seç'; return; }
            o.hidden = o.disabled = o.dataset.city !== city.value;
            if (o.hidden && o.selected) district.value = '';
            any = any || !o.hidden;
        });
        district.disabled = !any;
    };
    types.forEach(function (t) { t.addEventListener('change', syncType); });
    city.addEventListener('change', syncCity);
    syncType(); syncCity();
})();
</script>
</body>
</html>
