<?php
// Copy this file to config.local.php and fill it in. Never put real keys in this one: it is in git.
return [
    'host' => 'localhost',
    'user' => 'root',
    'password' => '',
    'name' => 'safarnydb',

    // The site's public address, without a slash at the end. Paymob sends its messages here, so localhost does not
    // work. To test on your own computer, use the address that ngrok gives you.
    'site_url' => 'https://example.com',

    // From the Paymob dashboard. Use the Test keys first. The keys and the integration ids must be the same mode.
    'paymob' => [
        'secret_key' => '',
        'public_key' => '',
        'hmac_secret' => '',
        'integration_ids' => [], // numbers, for example [123456] for cards or [123456, 123457] for cards and wallets
    ],
];
