<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\IdempotencyConflict;
use App\Http\Controllers\Controller;
use App\Services\CreateOrder;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use App\Services\OrderTextParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TwilioWhatsAppController extends Controller
{
    /**
     * Terima pesan WhatsApp via Twilio Sandbox (format form-encoded).
     * Teks seperti "2 Seblak Original" diubah menjadi pesanan QRIS menunggu konfirmasi admin.
     */
    public function receive(Request $request, CreateOrder $createOrder, OrderOutbox $outbox, OrderPublisher $publisher, OrderTextParser $parser): JsonResponse
    {
        $token = (string) config('twilio.auth_token');

        if ($token === '' || ! $this->signatureIsValid($request, $token)) {
            return response()->json(['message' => 'Tanda tangan webhook tidak valid.'], 401);
        }

        $summary = ['created' => 0, 'duplicate' => 0, 'ignored' => 0, 'conflict' => 0];
        $outcome = $this->handleMessage($request, $createOrder, $outbox, $publisher, $parser);
        $summary[$outcome]++;

        Log::info('Webhook Twilio WhatsApp diproses', $summary);

        return response()->json(['message' => 'ok', 'result' => $summary]);
    }

    /** Validasi X-Twilio-Signature: HMAC-SHA1(url + parameter terurut) dengan Auth Token. */
    private function signatureIsValid(Request $request, string $token): bool
    {
        $signature = (string) $request->header('X-Twilio-Signature', '');
        if ($signature === '') {
            return false;
        }

        $data = (string) (config('twilio.webhook_url') ?: $request->fullUrl());
        $params = $request->post();
        ksort($params);

        foreach ($params as $key => $value) {
            $data .= $key.(is_scalar($value) ? (string) $value : '');
        }

        $expected = base64_encode(hash_hmac('sha1', $data, $token, true));

        return hash_equals($expected, $signature);
    }

    /**
     * @return 'created'|'duplicate'|'ignored'|'conflict'
     */
    private function handleMessage(Request $request, CreateOrder $createOrder, OrderOutbox $outbox, OrderPublisher $publisher, OrderTextParser $parser): string
    {
        $messageId = (string) $request->input('MessageSid', '');
        if ($messageId === '') {
            return 'ignored';
        }

        $items = $parser->parse((string) $request->input('Body', ''));
        if ($items === []) {
            return 'ignored';
        }

        $nama = trim((string) $request->input('ProfileName', ''));
        $validated = [
            'nama_pelanggan' => mb_substr($nama !== '' ? $nama : 'Pelanggan WhatsApp', 0, 255),
            'items' => $items,
        ];
        $payloadHash = hash('sha256', json_encode($validated, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        try {
            $result = $createOrder->handle($validated, 'whatsapp', $outbox, $messageId, $payloadHash);
        } catch (IdempotencyConflict) {
            return 'conflict';
        }

        if ($result['created'] && $result['outbox'] !== null) {
            $publisher->publish($result['outbox']);
        }

        return $result['created'] ? 'created' : 'duplicate';
    }
}
