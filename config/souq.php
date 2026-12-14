<?php

return [
    'currency' => env('SOUQ_CURRENCY', 'EGP'),
    'currency_symbol' => 'ج.م',

    // Store-wide default VAT. Products may override it per row.
    'tax_rate' => (float) env('SOUQ_TAX_RATE', 14),

    'payment' => [
        // fake | paymob — the fake gateway is the only one used in tests.
        'default' => env('SOUQ_PAYMENT_GATEWAY', 'fake'),
    ],

    'paymob' => [
        'api_key' => env('PAYMOB_API_KEY'),
        'integration_id' => env('PAYMOB_INTEGRATION_ID'),
        'iframe_id' => env('PAYMOB_IFRAME_ID'),
        'hmac_secret' => env('PAYMOB_HMAC_SECRET'),
        'base_url' => 'https://accept.paymob.com/api',
    ],

    'store' => [
        'name' => 'سوق',
        'name_en' => 'Souq',
        'support_email' => 'support@souq.test',
    ],
];
