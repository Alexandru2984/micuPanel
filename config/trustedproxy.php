<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated addresses allowed to set X-Forwarded-* headers. The
    | default only trusts loopback: when Nginx already restores the visitor
    | address (real_ip module), REMOTE_ADDR is a visitor and must never be
    | trusted, otherwise clients can choose their own IP and URL host.
    | Do not set this to "*".
    |
    */

    'proxies' => env('TRUSTED_PROXIES', '127.0.0.1,::1'),

];
