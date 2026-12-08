<?php

return [
    'enabled' => (bool) env('AUTH_SHARED_ENABLED', false),
    'service' => 'pesanan',
    'token_expiration_minutes' => (int) env('AUTH_SHARED_TOKEN_EXPIRATION', 480),
];
