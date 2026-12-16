<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwilioWhatsAppNotifier
{
    /**
     * Kirim pesan WhatsApp via Twilio Messages API.
     * Tanpa ContentSid: teks bebas (hanya valid dalam jendela layanan 24 jam).
     * Dengan ContentSid: template yang sudah disetujui, dengan variabel opsional.
     *
     * @param  array<string, string>  $variables
     */
    public function send(string $to, string $text, ?string $contentSid = null, array $variables = []): bool
    {
        $accountSid = (string) config('twilio.account_sid');
        $token = (string) config('twilio.auth_token');
        $from = (string) config('twilio.whatsapp_from');

        if ($accountSid === '' || $token === '' || $from === '') {
            Log::info('Twilio notifier dilewati: kredensial belum dikonfigurasi.');

            return false;
        }

        $payload = [
            'From' => 'whatsapp:'.$this->nomor($from),
            'To' => 'whatsapp:'.$this->nomor($to),
        ];

        if ($contentSid !== null && $contentSid !== '') {
            $payload['ContentSid'] = $contentSid;
            if ($variables !== []) {
                $payload['ContentVariables'] = json_encode($variables, JSON_THROW_ON_ERROR);
            }
        } else {
            $payload['Body'] = $text;
        }

        $response = Http::withBasicAuth($accountSid, $token)
            ->asForm()
            ->timeout(10)
            ->post(sprintf('https://api.twilio.com/2010-04-01/Accounts/%s/Messages.json', $accountSid), $payload);

        if (! $response->successful()) {
            Log::warning('Gagal mengirim pesan WhatsApp via Twilio', ['status' => $response->status()]);

            return false;
        }

        return true;
    }

    private function nomor(string $nomor): string
    {
        $nomor = trim(str_replace('whatsapp:', '', $nomor));

        return str_starts_with($nomor, '+') ? $nomor : '+'.$nomor;
    }
}
