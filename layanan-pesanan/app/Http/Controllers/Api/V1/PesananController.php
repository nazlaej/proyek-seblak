<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Services\CreateOrder;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use App\Support\ApiProblem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => Order::with('items')->orderByDesc('id')->get(),
        ], 200);
    }

    public function store(Request $request, OrderPublisher $publisher, CreateOrder $createOrder, OrderOutbox $outbox)
    {
        $validated = $request->validate([
            'nama_pelanggan' => 'required|string|max:255',
            'metode_pembayaran' => 'nullable|string|max:50',
            'items' => 'required|array|min:1',
            'items.*.kode_menu' => 'required|string|exists:menus,kode',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        $result = $createOrder->handle($validated, 'lokal', $outbox);
        $publisher->publish($result['outbox']);

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $result['order'],
        ], 201)->header('Location', url('/api/v1/pesanan/'.$result['order']->id));
    }

    public function show(string $nomor)
    {
        $pesanan = Order::with('items')->find($nomor);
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
            'alasan_pembatalan' => 'required_if:status,dibatalkan|nullable|string|max:1000|prohibited_unless:status,dibatalkan',
        ]);
        $statusBaru = $validated['status'];
        $alasanPembatalan = $statusBaru === 'dibatalkan' ? $validated['alasan_pembatalan'] : null;

        // Pemeriksaan status, penguncian, pemulihan stok, dan perubahan status atomik.
        $hasil = DB::transaction(function () use ($nomor, $statusBaru, $alasanPembatalan, $outbox) {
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
            $alurStatus = [
                'diterima' => ['dimasak', 'dibatalkan'],
                'dimasak' => ['siap'],
                'siap' => ['selesai'],
                'selesai' => [],
                'dibatalkan' => [],
            ];

            if (! in_array($statusBaru, $alurStatus[$statusSekarang] ?? [], true)) {
                return ['problem' => [
                    'status' => 409,
                    'title' => 'Perubahan status tidak diperbolehkan',
                    'detail' => 'Status tidak dapat diubah dari '.$statusSekarang.' menjadi '.$statusBaru.'.',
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
            }

            $statusSebelumnya = $pesanan->status;
            $pesanan->update([
                'status' => $statusBaru,
                'alasan_pembatalan' => $alasanPembatalan,
            ]);
            $pesanan->refresh()->load('items');

            return [
                'order' => $pesanan,
                'outbox' => $outbox->recordStatusChanged($pesanan, $statusSebelumnya),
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
