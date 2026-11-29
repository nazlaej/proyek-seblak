<?php

return [
    'issuer' => env('OIDC_ISSUER'),
    'audience' => env('OIDC_AUDIENCE'),
    'jwks_url' => env('OIDC_JWKS_URL'),
    'allowed_clients' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('OIDC_ALLOWED_CLIENTS', '')),
    ))),
    'jwks_cache_seconds' => (int) env('OIDC_JWKS_CACHE_SECONDS', 300),
    'jwks_timeout' => (int) env('OIDC_JWKS_TIMEOUT', 3),
];
