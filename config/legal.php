<?php

/*
 * Yasal metinlerde (aydınlatma metinleri) kullanılan şirket bilgileri. Canlıya çıkmadan .env ile doldurulmalı.
 */
return [
    'company' => env('LEGAL_COMPANY', 'TamGelir'),
    'address' => env('LEGAL_ADDRESS'),
    'kvkk_email' => env('LEGAL_KVKK_EMAIL'),
    'mersis' => env('LEGAL_MERSIS'),
];
