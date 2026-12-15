<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppNotifier
{
    /** Kirim pesan teks ke pelanggan melalui WhatsApp Cloud API. */
    public function send(string $to, string $text): bool
    {
        $token = (string) config('whatsapp.access_token');
        $phoneNumberId = (string) config('whatsapp.phone_number_id');

        if ($token === '' || $phoneNumberId === '') {
            Log::info('WhatsApp notifier dilewati: kredensial belum dikonfigurasi.');

            return false;
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(10)
            ->post(
                sprintf('https://graph.facebook.com/%s/%s/messages', config('whatsapp.graph_version'), $phoneNumberId),
                [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => ['body' => $text],
                ],
            );

        if (! $response->successful()) {
            Log::warning('Gagal mengirim pesan WhatsApp', ['status' => $response->status()]);

            return false;
        }

        return true;
    }
}
