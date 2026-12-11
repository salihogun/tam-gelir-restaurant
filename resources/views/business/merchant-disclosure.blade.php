{{-- Üye işyeri (işletme başvurusu) KVKK aydınlatma metni. Şirket bilgileri config/legal.php'den gelir. --}}
@php
    $company = config('legal.company');
    $address = config('legal.address');
    $email = config('legal.kvkk_email');
    $mersis = config('legal.mersis');
    $companyLine = $company.($mersis ? ' (MERSİS: '.$mersis.')' : '').($address ? ', '.$address : '');
@endphp
<section class="ba-card ba-legal" id="aydinlatma-metni" aria-labelledby="tg-legal-title">
    <h2 id="tg-legal-title">Üye İşyeri Aydınlatma Metni</h2>
    <p class="ba-legal-lead">6698 sayılı Kişisel Verilerin Korunması Kanunu ("KVKK") madde 10 uyarınca, işletme başvurusu ve üye işyeri ilişkisi kapsamında işlenen kişisel verilerin hakkında seni bilgilendiririz.</p>

    <h3>1. Veri sorumlusu</h3>
    <p>Kişisel verilerin, veri sorumlusu sıfatıyla <b>{{ $companyLine }}</b> tarafından işlenir.</p>

    <h3>2. İşlenen kişisel veriler</h3>
    <ul>
        <li><b>Kimlik:</b> işletme sahibinin adı ve soyadı.</li>
        <li><b>İletişim:</b> e-posta adresi ve telefon numarası.</li>
        <li><b>İşletme bilgileri:</b> tabela adı, iş tipi (restoran / mağaza), mutfak ya da işletme türü, şube sayısı, satışa sunulacak ürün sayısı, il ve ilçe.</li>
        <li><b>Müşteri işlem:</b> başvurunun durumu, değerlendirme notları ve onaydan sonra açılan işletme hesabına ait kayıtlar.</li>
        <li><b>İşlem güvenliği:</b> başvurunun yapıldığı IP adresi, tarih ve saat bilgisi.</li>
    </ul>

    <h3>3. İşleme amaçları</h3>
    <ul>
        <li>Başvurunun alınması, incelenmesi, sonuçlandırılması ve sonucun sana bildirilmesi,</li>
        <li>Onay hâlinde üye işyeri sözleşmesinin kurulması, işletme panelinin ve giriş bilgilerinin oluşturulması,</li>
        <li>İşletmenin platformda yayınlanması, sipariş ve teslimat süreçlerinin yürütülmesi,</li>
        <li>Seninle iletişim kurulması, destek ve bilgilendirme hizmetlerinin sunulması,</li>
        <li>Kötüye kullanımın ve sahte başvuruların önlenmesi, bilgi güvenliğinin sağlanması,</li>
        <li>Mevzuattan doğan yükümlülüklerin yerine getirilmesi ve yetkili kurumların taleplerinin karşılanması.</li>
    </ul>

    <h3>4. Hukuki sebepler</h3>
    <p>Kişisel verilerin, KVKK madde 5/2 kapsamında; <b>(c)</b> bir sözleşmenin kurulması veya ifasıyla doğrudan ilgili olması, <b>(ç)</b> veri sorumlusunun hukuki yükümlülüğünü yerine getirebilmesi, <b>(e)</b> bir hakkın tesisi, kullanılması veya korunması ve <b>(f)</b> temel hak ve özgürlüklerine zarar vermemek kaydıyla veri sorumlusunun meşru menfaatleri hukuki sebeplerine dayanılarak işlenir.</p>

    <h3>5. Toplama yöntemi</h3>
    <p>Kişisel verilerin, bu sayfadaki başvuru formu aracılığıyla elektronik ortamda ve otomatik yollarla; onaydan sonra işletme paneli üzerinden toplanır.</p>

    <h3>6. Aktarım</h3>
    <p>Kişisel verilerin; yukarıdaki amaçlarla sınırlı olarak barındırma, e-posta ve SMS gibi hizmetleri sağlayan iş ortaklarımıza ve hizmet sağlayıcılarımıza, ayrıca hukuki yükümlülüklerimiz kapsamında talep hâlinde yetkili kamu kurum ve kuruluşlarına aktarılabilir. Onay hâlinde tabela adın, işletme türün ve konumun platformda müşterilere gösterilir; adın, soyadın, telefonun ve e-posta adresin müşterilerle paylaşılmaz.</p>

    <h3>7. Saklama süresi</h3>
    <p>Kişisel verilerin, işleme amaçlarının gerektirdiği süre ve ilgili mevzuatta öngörülen zamanaşımı ile saklama süreleri boyunca saklanır; sürenin sonunda silinir, yok edilir veya anonim hâle getirilir.</p>

    <h3>8. Hakların</h3>
    <p>KVKK madde 11 uyarınca; kişisel verilerinin işlenip işlenmediğini öğrenme, işlenmişse bilgi talep etme, işlenme amacını ve amacına uygun kullanılıp kullanılmadığını öğrenme, yurt içinde veya yurt dışında aktarıldığı üçüncü kişileri bilme, eksik veya yanlış işlenmişse düzeltilmesini, KVKK madde 7 çerçevesinde silinmesini veya yok edilmesini ve bu işlemlerin aktarıldığı üçüncü kişilere bildirilmesini isteme, münhasıran otomatik sistemlerle analiz edilmesi sonucu aleyhine bir sonucun ortaya çıkmasına itiraz etme ve kanuna aykırı işlenmesi sebebiyle zarara uğraman hâlinde zararın giderilmesini talep etme haklarına sahipsin.</p>
    <p>Bu haklarla ilgili taleplerini, Veri Sorumlusuna Başvuru Usul ve Esasları Hakkında Tebliğ'e uygun olarak
        @if ($email)
            <a href="mailto:{{ $email }}">{{ $email }}</a> adresine kayıtlı e-posta adresinden
        @else
            sitemizdeki iletişim kanalları üzerinden
        @endif
        yazılı olarak iletebilirsin. Talebin en geç 30 gün içinde ücretsiz olarak sonuçlandırılır.</p>
</section>
