<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\IdempotencyConflict;
use App\Http\Controllers\Controller;
use App\Services\CreateOrder;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use App\Support\ApiProblem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExternalOrderController extends Controller
{
    public function store(Request $request, CreateOrder $createOrder, OrderPublisher $publisher, OrderOutbox $outbox): JsonResponse
    {
        $validated = $request->validate([
            'sumber_pesanan' => 'required|string|in:whatsapp,gofood',
            'nama_pelanggan' => 'required|string|max:255',
            'metode_pembayaran' => 'nullable|string|in:tunai,QRIS',
            'items' => 'required|array|min:1',
            'items.*.kode_menu' => 'required|string|exists:menus,kode',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        $channel = $request->attributes->get('external_order_channel');
        if ($validated['sumber_pesanan'] !== $channel) {
            return ApiProblem::response(422, 'Sumber pesanan tidak sesuai', 'sumber_pesanan harus sesuai dengan kanal terautentikasi.', '/'.$request->path());
        }

        try {
            $result = $createOrder->handle(
                $validated,
                $channel,
                $outbox,
                $request->attributes->get('external_idempotency_key'),
                $request->attributes->get('external_payload_hash'),
            );
        } catch (IdempotencyConflict $exception) {
            return ApiProblem::response(409, 'Idempotency conflict', $exception->getMessage(), '/'.$request->path());
        }

        if ($result['created'] && $result['outbox'] !== null) {
            $publisher->publish($result['outbox']);
        }

        return response()->json([
            'message' => $result['created'] ? 'Pesanan eksternal berhasil diterima.' : 'Request duplikat; pesanan yang sama dikembalikan.',
            'data' => $result['order'],
        ], $result['created'] ? 201 : 200)->header('Location', url('/api/v1/pesanan/'.$result['order']->id));
    }
}
