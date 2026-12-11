<?php

namespace App\Services\Calls;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Test sürücüsü: gerçek arama yapmaz, isteği log'a yazar.
 * Numaralar log'da da maskelenir.
 */
class LogCallBridge implements CallBridge
{
    public function connect(string $callerPhone, string $calleePhone, array $context = []): CallResult
    {
        $reference = 'TEST-'.Str::upper(Str::random(8));

        Log::info('Numara gizli arama isteği (test modu)', [
            'reference' => $reference,
            'caller' => self::mask($callerPhone),
            'callee' => self::mask($calleePhone),
            ...$context,
        ]);

        return new CallResult(
            ok: true,
            message: 'Test modu: gerçek arama yapılmadı. Sağlayıcı bağlanınca önce restoranın telefonu çalacak, açınca müşteriye bağlanacak.',
            reference: $reference,
        );
    }

    public static function mask(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return strlen($digits) > 4 ? str_repeat('*', strlen($digits) - 2).substr($digits, -2) : '****';
    }
}
