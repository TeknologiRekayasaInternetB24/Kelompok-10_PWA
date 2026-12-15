<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Isi dengan daftar IP proxy dipisahkan koma (mis. IP Cloudflare) atau "*"
    | hanya jika origin tidak bisa diakses langsung tanpa proxy. Kosongkan jika
    | aplikasi diakses langsung. Nilai ini dibaca oleh middleware TrustProxies
    | bawaan Laravel.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
