<?php

return [
    // Set these secrets in the deployment environment; never commit their values.
    'secrets' => [
        'whatsapp' => env('EXTERNAL_ORDER_WHATSAPP_SECRET'),
        'gofood' => env('EXTERNAL_ORDER_GOFOOD_SECRET'),
    ],
    'signature_ttl' => (int) env('EXTERNAL_ORDER_SIGNATURE_TTL', 300),
];
