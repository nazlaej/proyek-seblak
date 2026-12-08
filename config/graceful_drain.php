<?php

return [
    'handler_deadline_seconds' => env('CONSUMER_HANDLER_DEADLINE_SECONDS'),
    'database_deadline_seconds' => env('CONSUMER_DATABASE_DEADLINE_SECONDS'),
    'publisher_confirm_deadline_seconds' => env('RABBITMQ_PUBLISH_CONFIRM_DEADLINE_SECONDS'),
    'cancel_deadline_seconds' => env('RABBITMQ_CANCEL_DEADLINE_SECONDS'),
    'channel_rpc_timeout_seconds' => env('RABBITMQ_CHANNEL_RPC_TIMEOUT_SECONDS'),
    'connection_close_timeout_seconds' => (float) env('RABBITMQ_CONNECTION_CLOSE_TIMEOUT_SECONDS', 3),
];
