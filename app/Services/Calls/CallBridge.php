<?php

namespace App\Services\Calls;

/**
 * Numara gizli arama (click-to-call / köprü arama).
 *
 * Sağlayıcı önce restoranı arar, restoran açınca müşteriye bağlar. İki taraf da
 * birbirinin numarasını görmez; arayan numara olarak platformun santral numarası görünür.
 * Gerçek sağlayıcı (Netgsm, Verimor, Twilio...) bu arayüzü uygulayan bir sınıfla eklenir.
 */
interface CallBridge
{
    /**
     * @param  string  $callerPhone  Önce aranacak taraf (restoran)
     * @param  string  $calleePhone  Bağlanacak taraf (müşteri)
     * @param  array<string, mixed>  $context  Kayıt için ek bilgi (sipariş no vb.)
     */
    public function connect(string $callerPhone, string $calleePhone, array $context = []): CallResult;
}
