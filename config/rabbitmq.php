<?php

return [
    'host' => env('RABBITMQ_HOST', 'rabbitmq'),
    'port' => (int) env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER'),
    'password' => env('RABBITMQ_PASSWORD'),
    'vhost' => env('RABBITMQ_VHOST', '/'),
    'read_write_timeout' => (float) env('RABBITMQ_READ_WRITE_TIMEOUT', 3),
    'keepalive' => (bool) env('RABBITMQ_KEEPALIVE', false),
    'heartbeat' => (int) env('RABBITMQ_HEARTBEAT', 0),
];
