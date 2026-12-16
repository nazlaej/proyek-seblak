<?php

return [
    // Auth Token akun Twilio, dipakai memvalidasi tanda tangan webhook (X-Twilio-Signature).
    'auth_token' => env('TWILIO_AUTH_TOKEN'),
    // Account SID dan nomor WhatsApp pengirim (format +62... atau +1...).
    'account_sid' => env('TWILIO_ACCOUNT_SID'),
    'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'),
    // URL publik webhook (https://.../api/v1/webhook/twilio) persis seperti yang diisi di konsol Twilio.
    // Diperlukan karena di balik tunnel/proxy skema request bisa terbaca http.
    'webhook_url' => env('TWILIO_WEBHOOK_URL'),
];
