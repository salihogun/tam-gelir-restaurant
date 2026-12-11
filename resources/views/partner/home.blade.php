@php
    $register = route('partner.register');
    $entryFee = \App\Support\Membership::money($membership->entry_fee);
    $monthlyFee = \App\Support\Membership::money($membership->monthly_fee);
    $vipOpen = $vipRemaining > 0;
    $vipDuration = \App\Support\Membership::vipDurationText();
    $login = route('filament.restoran.auth.login');
    $features = [
        ['🛎️', 'Gelen siparişler ve sesli zil', 'Yeni sipariş gelince panel çalar; onaylanmayan sipariş için uyarı bandı çıkar.'],
        ['🧾', 'Otomatik fiş yazdırma', 'Fiş yazıcısına bağlı bilgisayar yeni siparişleri kendiliğinden basar.'],
        ['👨‍🍳', 'Mutfak ekranı', 'Mutfaktaki ekrana yansıt; hazırlanan ve hazır siparişler tek bakışta.'],
        ['🛵', 'Kurye yönetimi', 'Kuryelerini ekle, siparişi ata; kurye kendi uygulamasından teslim eder.'],
        ['📍', 'Teslimat bölgesi ve ücreti', 'Yakın / uzak bölge, minimum sepet ve sepete göre kademeli getirme ücreti.'],
        ['🎁', 'Kampanyalar ve kuponlar', 'İlk sipariş, ücretsiz teslimat, happy hour, 1 alana 1 bedava ve daha fazlası.'],
        ['📱', 'QR masa menüsü', 'Salondaki müşteri masadaki QR koddan sipariş verir, sipariş panele düşer.'],
        ['📊', 'Satış raporları', 'Günlük, haftalık ve aylık ciro; en çok satan ürünler.'],
        ['🏬', 'Şubeler ve personel', 'Yeni şubeyi menüsüyle birlikte kopyala; personele yalnızca gereken yetkiyi ver.'],
        ['🎨', 'Restoran sayfası tasarımı', 'Kapak görseli, tema ve vitrin: restoranın sitede kendi sayfasına sahip olur.'],
    ];
    $faq = [
        ['Sipariş başına komisyon ödeyecek miyim?', 'Hayır. TamGelir\'de sipariş başına komisyon alınmaz. Üyelik; tek seferlik giriş ücreti ve aylık abonelikten oluşur, sipariş sayın arttıkça ödediğin tutar değişmez.'],
        ['Ücretsiz VIP üyelik nedir?', 'Lansmana özel, sınırlı sayıda işletmeye verilen üyeliktir: giriş ücreti ve aylık abonelik alınmaz ('.\App\Support\Membership::vipDurationText().'). Kayıt formunda VIP talebini işaretlemen yeterli. Kampanya sınırlı sayıda işletme içindir ve kontenjan dolunca sona erer.'],
        ['Kayıt olmak için neler gerekli?', 'Tabela adı, işletme sahibinin adı ve soyadı, iş tipi (restoran ya da mağaza), şube sayısı, mutfak ya da işletme türü, satışa sunacağın yaklaşık ürün sayısı, il / ilçe, e-posta ve telefon. Form birkaç dakika sürer.'],
        ['Başvurum nasıl sonuçlanır?', 'Ekibimiz başvuruları sırayla inceler. Onaylanırsa işletme panelinin giriş bilgileri e-posta adresine gönderilir; onaylanmazsa nedeni yine e-postayla bildirilir.'],
        ['Kendi kuryem yoksa ne olur?', 'Teslimat ayarlarından dış kuryeyi açabilirsin. Kendi kuryen varsa onu kullanır, yoğun saatlerde dış kuryeye geçiş yapabilirsin.'],
        ['Müşterinin telefon numarasını görecek miyim?', 'Hayır. Müşterinin telefonu ve e-postası restorana ve kuryeye gösterilmez; kurye gerekirse müşteriyi platform üzerinden numarası gizli arar.'],
        ['Birden fazla şubem var, ne yapmalıyım?', 'Başvuruda şube sayını belirt. Onaydan sonra Şubeler sayfasından yeni şube açıp menünü, çalışma saatlerini ve ayarlarını tek tıkla kopyalayabilirsin.'],
        ['Market ya da mağazam var, katılabilir miyim?', 'Mağaza paneli yakında açılıyor. Başvurunu şimdiden bırakabilirsin; hazır olduğunda seninle ilk biz iletişime geçeriz.'],
    ];
@endphp
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TamGelir İşletme · Restoranını komisyonsuz büyüt</title>
    <meta name="description" content="TamGelir'de restoranlar sipariş başına komisyon ödemez. Kayıt ol, menünü yükle, teslimat bölgeni belirle ve siparişleri tek panelden yönet.">
    <meta name="theme-color" content="#0077B6">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:title" content="TamGelir İşletme · Restoranını komisyonsuz büyüt">
    <meta property="og:description" content="Sipariş başına komisyon yok. Menünü yükle, siparişleri tek panelden yönet.">
    <meta property="og:type" content="website">
    <link rel="icon" href="{{ asset('assets/img/brand/icon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/css/partner.css') }}?v=3">
</head>
<body>
<a class="pt-skip" href="#icerik">İçeriğe geç</a>

<header class="pt-top" data-pt-top>
    <div class="pt-wrap pt-top-in">
        <a href="{{ route('partner.home') }}" class="pt-logo"><img src="{{ asset('assets/img/brand/logo-restoran.svg') }}" alt="TamGelir Restoran" height="36"></a>
        <nav class="pt-nav" aria-label="Sayfa bölümleri" data-pt-nav>
            <a href="#neden">Neden TamGelir</a>
            <a href="#nasil">Nasıl çalışır</a>
            <a href="#panel">Panel</a>
            <a href="#uyelik">Üyelik</a>
            <a href="#sss">Sık sorulanlar</a>
            <span class="pt-nav-cta">
                <a href="{{ $login }}" class="pt-btn pt-btn-ghost">Giriş yap</a>
                <a href="{{ $register }}" class="pt-btn pt-btn-coral">Kayıt ol</a>
            </span>
        </nav>
        <button type="button" class="pt-burger" aria-label="Menüyü aç" aria-expanded="false" data-pt-burger><span></span><span></span><span></span></button>
    </div>
</header>

<main id="icerik">
    {{-- Karşılama --}}
    <section class="pt-hero">
        <div class="pt-wrap pt-hero-in">
            <div class="pt-hero-text">
                @if ($vipOpen)
                    <a href="#uyelik" class="pt-vip-pill"><span>Lansmana özel</span> Ücretsiz VIP üyelik fırsatı <b aria-hidden="true">→</b></a>
                @else
                    <p class="pt-kicker">TamGelir İşletme</p>
                @endif
                <h1>Sipariş senin, <span>kazanç da tamamen senin.</span></h1>
                <p class="pt-lead">TamGelir'de restoranlar sipariş başına komisyon ödemez. Menünü yükle, teslimat bölgeni belirle, siparişleri tek panelden yönet.</p>
                <div class="pt-hero-cta">
                    <a href="{{ $register }}" class="pt-btn pt-btn-coral pt-btn-lg">Hemen kayıt ol</a>
                    <a href="#nasil" class="pt-btn pt-btn-ghost pt-btn-lg">Nasıl çalışır?</a>
                </div>
                <ul class="pt-trust">
                    <li><b>%0</b> sipariş komisyonu</li>
                    @if ($vipOpen)<li><b>Ücretsiz</b> VIP üyelik (sınırlı)</li>@endif
                    <li><b>{{ $cuisines }}</b> mutfak kategorisi</li>
                    <li><b>Kendi</b> kuryen ya da dış kurye</li>
                </ul>
            </div>
            <div class="pt-hero-art">@include('partner.illustrations.hero')</div>
        </div>
    </section>

    {{-- Lansman reklamı --}}
    @if ($vipOpen)
        <section class="pt-launch" aria-labelledby="pt-launch-title">
            <div class="pt-wrap">
                <div class="pt-launch-box">
                    <div class="pt-launch-art" aria-hidden="true">@include('partner.illustrations.vip')</div>
                    <div class="pt-launch-text">
                        <p class="pt-launch-tag">🎉 Lansmana özel</p>
                        <h2 id="pt-launch-title">İlk işletmelerimize <span>ücretsiz VIP üyelik</span></h2>
                        <p>TamGelir'in ilk ortaklarından ol: giriş ücreti yok, aylık abonelik yok, sipariş komisyonu yok. Kampanya sınırlı sayıda işletme içindir; yerler dolmadan başvur.</p>
                        <ul class="pt-launch-list">
                            <li><b>Ücretsiz</b><span>giriş</span></li>
                            <li><b>Ücretsiz</b><span>aylık abonelik</span></li>
                            <li><b>%0</b><span>sipariş komisyonu</span></li>
                        </ul>
                        <div class="pt-launch-cta">
                            <a href="{{ $register }}" class="pt-btn pt-btn-sun pt-btn-lg">Ücretsiz VIP için başvur</a>
                            <small>{{ ucfirst($vipDuration) }} · Başvuru ücretsizdir</small>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Neden --}}
    <section class="pt-sec" id="neden" aria-labelledby="pt-why">
        <div class="pt-wrap">
            <div class="pt-head">
                <p class="pt-eyebrow">Neden TamGelir?</p>
                <h2 id="pt-why">Restoranın için adil bir sipariş kanalı</h2>
            </div>
            <div class="pt-why">
                <article class="pt-why-card c-coral"><span aria-hidden="true">💸</span><h3>Komisyon yok</h3><p>Her siparişin tutarı sana kalır. Kazancını komisyon yerine müşterine indirim olarak yansıtabilirsin.</p></article>
                <article class="pt-why-card c-blue"><span aria-hidden="true">🏷️</span><h3>Fiyat ve kampanya sende</h3><p>Fiyatlarını, kuponlarını ve kampanyalarını kendin belirlersin; hepsi doğrudan senin müşterine.</p></article>
                <article class="pt-why-card c-mint"><span aria-hidden="true">🗺️</span><h3>Teslimat senin kurallarınla</h3><p>Hangi mesafeye, hangi minimum sepetle, ne kadar getirme ücretiyle gideceğine sen karar verirsin.</p></article>
                <article class="pt-why-card c-sun"><span aria-hidden="true">🔒</span><h3>Müşteri gizliliği</h3><p>Müşterinin telefonu ve e-postası kimseye gösterilmez; arama platform üzerinden yapılır.</p></article>
            </div>
        </div>
    </section>

    {{-- Nasıl çalışır --}}
    <section class="pt-sec pt-sec-tint" id="nasil" aria-labelledby="pt-how">
        <div class="pt-wrap">
            <div class="pt-head">
                <p class="pt-eyebrow">4 adımda yayında</p>
                <h2 id="pt-how">Nasıl çalışır?</h2>
            </div>
            <ol class="pt-steps">
                <li><span class="pt-step-no">1</span><span class="pt-step-ico" aria-hidden="true">📝</span><h3>Kayıt ol</h3><p>Tabela adını, iş tipini, şube ve ürün sayını, iletişim bilgilerini içeren kısa formu doldur.</p></li>
                <li><span class="pt-step-no">2</span><span class="pt-step-ico" aria-hidden="true">🔎</span><h3>İnceleme</h3><p>Ekibimiz başvurunu inceler. Onaylanınca panel giriş bilgilerin e-postana gelir.</p></li>
                <li><span class="pt-step-no">3</span><span class="pt-step-ico" aria-hidden="true">🧑‍🍳</span><h3>Panelini kur</h3><p>Adresini ve konumunu gir, menünü yükle, çalışma saatlerini ve teslimat ayarlarını belirle.</p></li>
                <li><span class="pt-step-no">4</span><span class="pt-step-ico" aria-hidden="true">🚀</span><h3>Yayına çık</h3><p>Restoranın TamGelir'de listelenir, siparişler doğrudan paneline düşmeye başlar.</p></li>
            </ol>
            <div class="pt-center"><a href="{{ $register }}" class="pt-btn pt-btn-primary pt-btn-lg">Kayda başla</a></div>
        </div>
    </section>

    {{-- Panel --}}
    <section class="pt-sec" id="panel" aria-labelledby="pt-panel">
        <div class="pt-wrap pt-split">
            <div class="pt-split-art">@include('partner.illustrations.panel')</div>
            <div>
                <p class="pt-eyebrow">İşletme paneli</p>
                <h2 id="pt-panel">Siparişten rapora, her şey tek ekranda</h2>
                <p class="pt-lead">Telefondan, tabletten ya da kasadaki bilgisayardan çalışır. Kurulum gerekmez; tarayıcıdan giriş yapman yeterli.</p>
            </div>
        </div>
        <div class="pt-wrap">
            <ul class="pt-features">
                @foreach ($features as [$ico, $title, $text])
                    <li><span aria-hidden="true">{{ $ico }}</span><div><h3>{{ $title }}</h3><p>{{ $text }}</p></div></li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Kurye --}}
    <section class="pt-sec pt-sec-mint" aria-labelledby="pt-courier">
        <div class="pt-wrap pt-split pt-split-rev">
            <div>
                <p class="pt-eyebrow">Teslimat</p>
                <h2 id="pt-courier">Kuryen var mı, yok mu? İkisi de olur.</h2>
                <ul class="pt-checks">
                    <li>Kendi kuryelerini panelden ekle, siparişi tek tıkla ata ya da otomatik dağıt.</li>
                    <li>Kuryen yoksa ya da yoğun saatteysen dış kuryeye geç.</li>
                    <li>Kurye kendi uygulamasından siparişi teslim alır, müşteriyi numarasını görmeden arar.</li>
                    <li>Teslimat, müşterideki kodla doğrulanır; mesafe her siparişte görünür.</li>
                </ul>
            </div>
            <div class="pt-split-art">@include('partner.illustrations.courier')</div>
        </div>
    </section>

    {{-- Kimler --}}
    <section class="pt-sec" aria-labelledby="pt-who">
        <div class="pt-wrap">
            <div class="pt-head">
                <p class="pt-eyebrow">Kimler katılabilir?</p>
                <h2 id="pt-who">Restoranlar bugün, mağazalar çok yakında</h2>
            </div>
            <div class="pt-who">
                <article class="pt-who-card">
                    <div class="pt-who-art">@include('partner.illustrations.restaurant')</div>
                    <h3>Restoranlar</h3>
                    <p>Kebaptan sushiye, kahvaltıdan tatlıya; {{ $cuisines }} mutfak kategorisinde restoranlar TamGelir'de.</p>
                    <a href="{{ $register }}" class="pt-btn pt-btn-primary">Restoranımı ekle</a>
                </article>
                <article class="pt-who-card">
                    <div class="pt-who-art">@include('partner.illustrations.store')</div>
                    <h3>Mağazalar</h3>
                    <p>Market, bakkal, manav, kasap, fırın, kuruyemiş, çiçekçi… Mağaza paneli hazırlanıyor; başvurunu şimdiden bırak.</p>
                    <a href="{{ $register }}?tip=magaza" class="pt-btn pt-btn-ghost">Mağaza başvurusu</a>
                </article>
            </div>
        </div>
    </section>

    {{-- Üyelik --}}
    <section class="pt-sec" id="uyelik" aria-labelledby="pt-plans">
        <div class="pt-wrap">
            <div class="pt-head">
                <p class="pt-eyebrow">Üyelik</p>
                <h2 id="pt-plans">Komisyon yok, sabit ve öngörülebilir üyelik</h2>
                <p class="pt-lead pt-lead-center">Sipariş başına kesinti yerine tek seferlik giriş ücreti ve aylık abonelik. Ne kadar çok satarsan, kazancın o kadar büyür.</p>
            </div>
            <div class="pt-plans">
                <article class="pt-plan pt-plan-vip {{ $vipOpen ? '' : 'is-full' }}">
                    <span class="pt-plan-tag">{{ $vipOpen ? 'Lansmana özel' : 'Kontenjan doldu' }}</span>
                    <h3>VIP üyelik</h3>
                    <p class="pt-price"><b>Ücretsiz</b> <span>giriş</span></p>
                    <p class="pt-price"><b>Ücretsiz</b> <span>aylık abonelik</span></p>
                    <ul class="pt-plan-list">
                        <li>{{ ucfirst(\App\Support\Membership::vipDurationText()) }}</li>
                        <li>Panelin tüm özellikleri</li>
                        <li>Sipariş başına komisyon yok</li>
                    </ul>
                    @if ($vipOpen)
                        <p class="pt-plan-note">Lansmana özel, sınırlı sayıda işletmeye.</p>
                        <a href="{{ $register }}" class="pt-btn pt-btn-coral pt-btn-lg">VIP için kayıt ol</a>
                    @else
                        <p class="pt-plan-note">Ücretsiz VIP kontenjanı doldu. Standart üyelikle hemen başvurabilirsin.</p>
                    @endif
                </article>
                <article class="pt-plan">
                    <span class="pt-plan-tag pt-plan-tag-soft">Standart</span>
                    <h3>Standart üyelik</h3>
                    <p class="pt-price">@if ($entryFee)<b>{{ $entryFee }}</b>@else<b class="pt-price-tba">Yakında</b>@endif <span>tek seferlik giriş ücreti</span></p>
                    <p class="pt-price">@if ($monthlyFee)<b>{{ $monthlyFee }}</b>@else<b class="pt-price-tba">Yakında</b>@endif <span>/ ay abonelik</span></p>
                    <ul class="pt-plan-list">
                        <li>Panelin tüm özellikleri</li>
                        <li>Sipariş başına komisyon yok</li>
                        <li>Sabit aylık ücret, sürpriz kesinti yok</li>
                    </ul>
                    @if (! $entryFee || ! $monthlyFee)<p class="pt-plan-note">Ücretler lansmandan sonra açıklanacak.</p>@endif
                    <a href="{{ $register }}" class="pt-btn pt-btn-ghost pt-btn-lg">Kayıt ol</a>
                </article>
            </div>
        </div>
    </section>

    {{-- SSS --}}
    <section class="pt-sec pt-sec-tint" id="sss" aria-labelledby="pt-faq">
        <div class="pt-wrap pt-faq-wrap">
            <div class="pt-head">
                <p class="pt-eyebrow">Sık sorulanlar</p>
                <h2 id="pt-faq">Aklına takılanlar</h2>
            </div>
            <div class="pt-faq">
                @foreach ($faq as $i => [$q, $a])
                    <details @if ($i === 0) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Son çağrı --}}
    <section class="pt-cta">
        <div class="pt-wrap pt-cta-in">
            <div>
                <h2>Mutfağın hazırsa, biz de hazırız.</h2>
                <p>@if ($vipOpen)Lansmana özel ücretsiz VIP üyelik için kaydını şimdi bırak.@else Kaydını bırak, ekibimiz seninle iletişime geçsin.@endif</p>
            </div>
            <div class="pt-cta-btns">
                <a href="{{ $register }}" class="pt-btn pt-btn-white pt-btn-lg">Kayıt ol</a>
                <a href="{{ $login }}" class="pt-btn pt-btn-outline-white pt-btn-lg">Giriş yap</a>
            </div>
        </div>
    </section>
</main>

<footer class="pt-foot">
    <div class="pt-wrap pt-foot-in">
        <img src="{{ asset('assets/img/brand/logo-restoran-white.svg') }}" alt="TamGelir Restoran" height="32">
        <nav aria-label="Alt bağlantılar">
            <a href="{{ $register }}">Kayıt ol</a>
            <a href="{{ $login }}">Giriş yap</a>
            <a href="{{ $register }}#aydinlatma-metni">Üye işyeri aydınlatma metni</a>
            <a href="{{ config('panels.site_url') }}">TamGelir'de sipariş ver</a>
        </nav>
        <p>© {{ date('Y') }} TamGelir</p>
    </div>
</footer>

<script>
(function () {
    var top = document.querySelector('[data-pt-top]');
    var burger = document.querySelector('[data-pt-burger]');
    var nav = document.querySelector('[data-pt-nav]');
    var onScroll = function () { top.classList.toggle('is-scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
    burger.addEventListener('click', function () {
        var open = !nav.classList.contains('is-open');
        nav.classList.toggle('is-open', open);
        burger.setAttribute('aria-expanded', open ? 'true' : 'false');
        burger.setAttribute('aria-label', open ? 'Menüyü kapat' : 'Menüyü aç');
    });
    nav.addEventListener('click', function (e) { if (e.target.closest('a')) { nav.classList.remove('is-open'); burger.setAttribute('aria-expanded', 'false'); } });
})();
</script>
</body>
</html>
