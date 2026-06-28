<?php

return [
    'issuer_url'      => env('WALTID_ISSUER_URL',  'http://localhost:7002'),
    'wallet_url'      => env('WALTID_WALLET_URL',  'http://localhost:7001'),
    'verifier_url'    => env('WALTID_VERIFIER_URL', 'http://localhost:7003'),
    'holder_email'    => env('WALTID_HOLDER_EMAIL',    'mkaringama@wuri.com'),
    'holder_password' => env('WALTID_HOLDER_PASSWORD', 'password'),
];
