<?php

/*
|--------------------------------------------------------------------------
| bKash Dynamic Charging – Payment Only
|--------------------------------------------------------------------------
|
| Credentials live ONLY in .env (never commit them). The registration fee is
| fixed here; the bKash service charge is added on bKash's own checkout page.
|
*/

return [

    'enabled' => (bool) env('BKASH_ENABLED', false),

    'base_url' => rtrim((string) env('BKASH_BASE_URL', 'https://sbdynamic.pay.bka.sh/v1'), '/'),

    'username' => env('BKASH_USERNAME'),
    'password' => env('BKASH_PASSWORD'),
    'app_key' => env('BKASH_APP_KEY'),
    'app_secret' => env('BKASH_APP_SECRET'),

    // Registration fee in BDT, sent to bKash as the payment amount.
    'fee' => (float) env('REGISTRATION_FEE', 500),
    'currency' => 'BDT',
    'mode' => '1011', // Dynamic Charging – Payment Only
    'intent' => 'sale',

    // bKash asks for a 30 second timeout on every call.
    'timeout' => 30,
    'connect_timeout' => 10,

    // Grant Token may be called at most twice an hour; renew this many seconds before expiry.
    'token_refresh_margin' => 300,

    // Hosts bKash may send customers to; anything else is rejected.
    'checkout_hosts' => ['bka.sh', 'bkash.com'],

    // Unfinished payments older than this (minutes) are closed by bkash:reconcile.
    'expire_after_minutes' => 30,

    'endpoints' => [
        'grant_token' => '/auth/grant-token',
        'create' => '/payment/create',
        'execute' => '/payment/execute',
        'query' => '/query/payment',
        'search' => '/search/transaction',
    ],

];
