<?php

return [
    // Nilai diisi lewat environment server, bukan di source code.
    'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
    'app_secret' => env('WHATSAPP_APP_SECRET'),
    'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
    'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v21.0'),
];
