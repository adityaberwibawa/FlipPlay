<?php

return [
    /*
    |--------------------------------------------------------------------------
    | JWT Secret
    |--------------------------------------------------------------------------
    |
    | Kunci HMAC untuk menandatangani dan memverifikasi token. Gunakan nilai
    | acak khusus JWT, jangan memakai ulang kredensial lain di production.
    |
    */

    'secret' => env('JWT_SECRET') ?: env('APP_KEY'),

    /*
    |--------------------------------------------------------------------------
    | JWT Issuer & TTL
    |--------------------------------------------------------------------------
    |
    | `issuer` dicocokkan saat token diverifikasi. `ttl` adalah masa berlaku
    | token dalam menit.
    |
    */

    'issuer' => env('JWT_ISSUER', env('APP_URL', 'http://localhost')),

    'ttl' => (int) env('JWT_TTL', 120),

    /*
    |--------------------------------------------------------------------------
    | Leeway
    |--------------------------------------------------------------------------
    |
    | Toleransi detik untuk perbedaan jam antara server yang menandatangani
    | dan memverifikasi token.
    |
    */

    'leeway' => (int) env('JWT_LEEWAY', 30),
];
