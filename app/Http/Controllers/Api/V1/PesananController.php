<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\IdempotencyConflict;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Topping;
use App\Services\CreateOrder;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use App\Support\ApiProblem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => Order::with(['items.toppings', 'statusHistories', 'paymentHistories'])->orderByDesc('id')->get(),
        ], 200);
    }

    public function store(Request $request, OrderPublisher $publisher, CreateOrder $createOrder, OrderOutbox $outbox)
    {
        $namaPelanggan = $request->input('nama_pelanggan');
        $metodePembayaran = $request->input('metode_pembayaran');
        $items = $request->input('items');

        if (is_string($namaPelanggan)) {
            $namaPelanggan = trim($namaPelanggan);
        }

        if (is_string($metodePembayaran)) {
            $metodePembayaran = trim($metodePembayaran);
            $metodePembayaran = $metodePembayaran === '' ? null : $metodePembayaran;
        }

        if (is_array($items)) {
            $items = array_map(static function (mixed $item): mixed {
                if (is_array($item) && isset($item['kode_menu']) && is_string($item['kode_menu'])) {
                    $item['kode_menu'] = trim($item['kode_menu']);
                }

                return $item;
            }, $items);
        }

        $request->merge([
            'nama_pelanggan' => $namaPelanggan,
            'metode_pembayaran' => $metodePembayaran,
            'level_pedas' => $request->input('level_pedas'),
            'catatan_pesanan' => $request->input('catatan_pesanan'),
            'items' => $items,
        ]);

        $validated = $request->validate([
            'nama_pelanggan' => 'required|string|max:255',
            'metode_pembayaran' => 'nullable|string|max:50',
            'level_pedas' => 'nullable|integer|between:0,5',
            'catatan_pesanan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.kode_menu' => 'required|string|exists:menus,kode',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.level_pedas' => 'nullable|integer|between:0,5',
            'items.*.catatan' => 'nullable|string|max:1000',
            'items.*.toppings' => 'sometimes|array',
            'items.*.toppings.*.topping_id' => 'required|integer|distinct|exists:toppings,id',
            'items.*.toppings.*.jumlah' => 'required|integer|min:1|max:20',
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');
        if (! is_string($idempotencyKey) || ! preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/i', $idempotencyKey)) {
            throw ValidationException::withMessages([
                'Idempotency-Key' => ['Header Idempotency-Key wajib berisi UUID yang valid.'],
            ]);
        }

        $canonicalPayload = [
            'nama_pelanggan' => $validated['nama_pelanggan'],
            'metode_pembayaran' => $validated['metode_pembayaran'] ?? null,
            ...(isset($validated['level_pedas']) ? ['level_pedas' => (int) $validated['level_pedas']] : []),
            ...(isset($validated['catatan_pesanan']) ? ['catatan_pesanan' => trim((string) $validated['catatan_pesanan'])] : []),
            'items' => array_map(static fn (array $item): array => [
                'kode_menu' => trim($item['kode_menu']),
                'jumlah' => (int) $item['jumlah'],
                'level_pedas' => (int) ($item['level_pedas'] ?? 0),
                'catatan' => isset($item['catatan']) ? trim($item['catatan']) : null,
                'toppings' => collect($item['toppings'] ?? [])->map(fn (array $topping): array => [
                    'topping_id' => (int) $topping['topping_id'],
                    'jumlah' => (int) $topping['jumlah'],
                ])->sortBy('topping_id')->values()->all(),
            ], $validated['items']),
        ];
        $payloadHash = hash('sha256', json_encode($canonicalPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        try {
            $result = $createOrder->handle($canonicalPayload, 'lokal', $outbox, $idempotencyKey, $payloadHash, [
                'id' => $request->user()?->getAuthIdentifier(), 'name' => $request->user()?->name,
            ]);
        } catch (IdempotencyConflict $exception) {
            return ApiProblem::response(409, 'Konflik idempotensi', $exception->getMessage(), '/api/v1/pesanan');
        }

        if ($result['created'] && $result['outbox'] !== null) {
            $publisher->publish($result['outbox']);
        }

        return response()->json([
            'message' => $result['created'] ? 'Pesanan berhasil dibuat.' : 'Request duplikat; pesanan yang sama dikembalikan.',
            'data' => $result['order'],
        ], $result['created'] ? 201 : 200)->header('Location', url('/api/v1/pesanan/'.$result['order']->id));
    }

    public function show(string $nomor)
    {
        $pesanan = Order::with(['items.toppings', 'statusHistories', 'paymentHistories'])->find($nomor);
        if (! $pesanan) {
            return ApiProblem::response(
                404,
                'Pesanan tidak ditemukan',
                'Pesanan dengan nomor tersebut tidak ada.',
                '/api/v1/pesanan/'.$nomor,
            );
        }

        // Alasan pembatalan adalah catatan internal; jangan sertakan di detail pelanggan publik.
        $pesanan->makeHidden(['alasan_pembatalan']);

        return response()->json(['data' => $pesanan], 200);
    }

    public function ubahStatus(Request $request, OrderPublisher $publisher, OrderOutbox $outbox, string $nomor)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:dimasak,siap,selesai,dibatalkan',
            'alasan_pembatalan' => 'required_if:status,dibatalkan|nullable|string|prohibited_unless:status,dibatalkan',
        ]);
        $statusBaru = $validated['status'];
        $alasanPembatalan = $statusBaru === 'dibatalkan' ? $validated['alasan_pembatalan'] : null;

        // Pemeriksaan status, penguncian, pemulihan stok, dan perubahan status atomik.
        $actor = $request->user();
        $hasil = DB::transaction(function () use ($nomor, $statusBaru, $alasanPembatalan, $outbox, $actor) {
            $pesanan = Order::whereKey($nomor)->lockForUpdate()->first();
            if (! $pesanan) {
                return ['problem' => [
                    'status' => 404,
                    'title' => 'Pesanan tidak ditemukan',
                    'detail' => 'Pesanan dengan nomor tersebut tidak ada.',
                    'instance' => '/api/v1/pesanan/'.$nomor.'/perubahan-status',
                    'extensions' => [],
                ]];
            }

            $statusSekarang = $pesanan->status;
            $alurStatus = ['menunggu' => ['dibatalkan'], 'diterima' => ['dibatalkan'], 'siap' => ['selesai']];

            if (! in_array($statusBaru, $alurStatus[$statusSekarang] ?? [], true)) {
                $detail = $statusBaru === 'dibatalkan' && in_array($statusSekarang, ['dimasak', 'siap', 'selesai'], true)
                    ? 'Pesanan sudah mulai dimasak dan tidak dapat dibatalkan.'
                    : 'Status tidak dapat diubah dari '.$statusSekarang.' menjadi '.$statusBaru.'.';

                return ['problem' => [
                    'status' => 409,
                    'title' => 'Perubahan status tidak diperbolehkan',
                    'detail' => $detail,
                    'instance' => '/api/v1/pesanan/'.$nomor.'/perubahan-status',
                    'extensions' => [
                        'status_sekarang' => $statusSekarang,
                        'status_diminta' => $statusBaru,
                    ],
                ]];
            }

            if ($statusBaru === 'dibatalkan') {
                $pesanan->load('items');
                $jumlahPerMenu = $pesanan->items
                    ->groupBy('menu_id')
                    ->map(fn ($items) => $items->sum('jumlah'))
                    ->sortKeys();

                foreach ($jumlahPerMenu as $menuId => $jumlah) {
                    $menu = Menu::whereKey($menuId)->lockForUpdate()->first();
                    if ($menu) {
                        $menu->increment('stok', (int) $jumlah);
                    }
                }

                $pesanan->load('items.toppings');
                foreach ($pesanan->items as $item) {
                    foreach ($item->toppings->where('stok_dikurangi', true) as $pilihan) {
                        $topping = Topping::query()->whereKey($pilihan->topping_id)->lockForUpdate()->first();
                        if ($topping !== null) {
                            $topping->increment('stok', $pilihan->jumlah * $item->jumlah);
                        }
                    }
                }
            }

            $statusSebelumnya = $pesanan->status;
            $pesanan->update([
                'status' => $statusBaru,
                'alasan_pembatalan' => $alasanPembatalan,
            ]);
            $pesanan->refresh()->load('items');

            return [
                'order' => $pesanan,
                'history' => OrderStatusHistory::query()->create([
                    'order_id' => $pesanan->id,
                    'status_sebelum' => $statusSebelumnya,
                    'status_sesudah' => $statusBaru,
                    'aktor_layanan' => 'kasir',
                    'aktor_id' => (string) $actor?->getAuthIdentifier(),
                    'aktor_nama' => $actor?->name,
                    'alasan' => $alasanPembatalan,
                    'terjadi_pada' => now(),
                ]),
                'outbox' => $outbox->recordStatusChanged($pesanan, $statusSebelumnya, [
                    'service' => 'kasir', 'id' => $actor?->getAuthIdentifier(), 'name' => $actor?->name,
                ]),
            ];
        });

        if (isset($hasil['problem'])) {
            $problem = $hasil['problem'];

            return ApiProblem::response(
                $problem['status'],
                $problem['title'],
                $problem['detail'],
                $problem['instance'],
                $problem['extensions'],
            );
        }

        $publisher->publish($hasil['outbox']);

        return response()->json([
            'message' => 'Status pesanan berhasil diperbarui.',
            'data' => $hasil['order'],
        ], 200);
    }
}
