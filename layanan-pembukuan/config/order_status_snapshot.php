<?php

return [
    'token_url' => env('PESANAN_OIDC_TOKEN_URL'),
    'client_id' => env('PESANAN_OIDC_CLIENT_ID'),
    'client_secret' => env('PESANAN_OIDC_CLIENT_SECRET'),
    'scope' => env('PESANAN_OIDC_SCOPE', 'pesanan:status'),
    'snapshot_url' => env('PESANAN_SNAPSHOT_URL'),
    'connect_timeout' => (int) env('PESANAN_OIDC_CONNECT_TIMEOUT', 3),
    'timeout' => (int) env('PESANAN_OIDC_TIMEOUT', 10),
    'page_size' => (int) env('PESANAN_SNAPSHOT_PAGE_SIZE', 500),
];
