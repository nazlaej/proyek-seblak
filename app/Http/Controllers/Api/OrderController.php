<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\IdempotencyConflict;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\CreateOrder;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use App\Support\ApiProblem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(
        Request $request,
        OrderPublisher $publisher,
        CreateOrder $createOrder,
        OrderOutbox $outbox,
    ): JsonResponse {
        $namaPelanggan = $request->input('nama_pelanggan');
        $namaMenu = $request->input('nama_menu');
        $metodePembayaran = $request->input('metode_pembayaran');

        $request->merge([
            'nama_pelanggan' => is_string($namaPelanggan) ? trim($namaPelanggan) : $namaPelanggan,
            'nama_menu' => is_string($namaMenu) ? trim($namaMenu) : $namaMenu,
            'metode_pembayaran' => is_string($metodePembayaran) ? (trim($metodePembayaran) ?: null) : $metodePembayaran,
        ]);

        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'nama_menu' => ['required', 'string', 'max:255'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'metode_pembayaran' => ['nullable', 'string', 'max:50'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');
        if (! is_string($idempotencyKey) || ! preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/i', $idempotencyKey)) {
            throw ValidationException::withMessages([
                'Idempotency-Key' => ['Header Idempotency-Key wajib berisi UUID yang valid.'],
            ]);
        }

        $menuCandidates = Menu::query()
            ->where('nama_menu', $validated['nama_menu'])
            ->get()
            ->filter(fn (Menu $menu): bool => $menu->nama_menu === $validated['nama_menu'])
            ->take(2)
            ->values();

        if ($menuCandidates->count() !== 1) {
            throw ValidationException::withMessages([
                'nama_menu' => ['Nama menu tidak ditemukan atau tidak unik pada katalog.'],
            ]);
        }

        $canonicalPayload = [
            'nama_pelanggan' => $validated['nama_pelanggan'],
            'metode_pembayaran' => $validated['metode_pembayaran'] ?? null,
            'items' => [[
                'kode_menu' => $menuCandidates->sole()->kode,
                'jumlah' => (int) $validated['jumlah'],
                'level_pedas' => 0,
                'catatan' => null,
                'toppings' => [],
            ]],
        ];
        $payloadHash = hash('sha256', json_encode(
            $canonicalPayload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ));

        try {
            $result = $createOrder->handle(
                $canonicalPayload,
                'lokal',
                $outbox,
                $idempotencyKey,
                $payloadHash,
                ['id' => $request->user()?->getAuthIdentifier(), 'name' => $request->user()?->name],
            );
        } catch (IdempotencyConflict $exception) {
            return ApiProblem::response(409, 'Konflik idempotensi', $exception->getMessage(), '/api/orders');
        }

        if ($result['created'] && $result['outbox'] !== null) {
            $publisher->publish($result['outbox']);
        }

        return response()->json([
            'message' => $result['created'] ? 'Pesanan berhasil dibuat.' : 'Request duplikat; pesanan yang sama dikembalikan.',
            'data' => $result['order'],
        ], $result['created'] ? 201 : 200);
    }
}
