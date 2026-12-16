<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\IdempotencyConflict;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\CreateOrder;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use App\Services\OrderTextParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    /** Verifikasi webhook dari Meta (hub.challenge). */
    public function verify(Request $request): Response|JsonResponse
    {
        $mode = (string) $request->query('hub_mode');
        $token = (string) $request->query('hub_verify_token');
        $challenge = (string) $request->query('hub_challenge');
        $expected = (string) config('whatsapp.verify_token');

        if ($mode === 'subscribe' && $expected !== '' && hash_equals($expected, $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response()->json(['message' => 'Verifikasi webhook gagal.'], 403);
    }

    /** Terima pesan WhatsApp (payload resmi Meta): order katalog atau teks "2 Nama Menu". */
    public function receive(Request $request, CreateOrder $createOrder, OrderOutbox $outbox, OrderPublisher $publisher, OrderTextParser $parser): JsonResponse
    {
        $secret = (string) config('whatsapp.app_secret');
        $signature = strtolower((string) $request->header('X-Hub-Signature-256', ''));
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        if ($secret === '' || $signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Tanda tangan webhook tidak valid.'], 401);
        }

        $payload = $request->json()->all();
        $summary = ['created' => 0, 'duplicate' => 0, 'ignored' => 0, 'conflict' => 0];

        foreach ((array) data_get($payload, 'entry', []) as $entry) {
            foreach ((array) data_get($entry, 'changes', []) as $change) {
                $value = (array) ($change['value'] ?? []);
                $nama = (string) (data_get($value, 'contacts.0.profile.name') ?? 'Pelanggan WhatsApp');

                foreach ((array) data_get($value, 'messages', []) as $message) {
                    $outcome = $this->handleMessage((array) $message, $nama, $createOrder, $outbox, $publisher, $parser);
                    $summary[$outcome] = ($summary[$outcome] ?? 0) + 1;
                }
            }
        }

        Log::info('Webhook WhatsApp diproses', $summary);

        // Meta mengharapkan 200 agar tidak mengirim ulang; kesalahan bisnis ditangani internal.
        return response()->json(['message' => 'ok', 'result' => $summary], 200);
    }

    /**
     * @return 'created'|'duplicate'|'ignored'|'conflict'
     */
    private function handleMessage(array $message, string $nama, CreateOrder $createOrder, OrderOutbox $outbox, OrderPublisher $publisher, OrderTextParser $parser): string
    {
        $messageId = $message['id'] ?? null;
        if (! is_string($messageId) || $messageId === '') {
            return 'ignored';
        }

        $items = match ($message['type'] ?? null) {
            'order' => $this->orderItems($message, $messageId),
            'text' => $parser->parse((string) data_get($message, 'text.body', '')),
            default => [],
        };

        if ($items === []) {
            return 'ignored';
        }

        $validated = ['nama_pelanggan' => mb_substr($nama, 0, 255), 'items' => $items];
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

    /**
     * @return array<int, array{kode_menu: string, jumlah: int}>
     */
    private function orderItems(array $message, string $messageId): array
    {
        $items = [];
        foreach ((array) data_get($message, 'order.product_items', []) as $product) {
            $kode = $product['product_retailer_id'] ?? null;
            $jumlah = (int) ($product['quantity'] ?? 0);
            if (! is_string($kode) || $jumlah < 1) {
                continue;
            }

            $menu = Menu::query()->where('kode', $kode)->first();
            if ($menu === null) {
                Log::warning('Menu WhatsApp tidak dikenal', ['retailer_id' => $kode, 'message_id' => $messageId]);

                return [];
            }

            $items[] = ['kode_menu' => $menu->kode, 'jumlah' => $jumlah];
        }

        return $items;
    }
}
