<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'pemilik', 403);

        return response()->json([
            'data' => Order::query()
                ->where('metode_pembayaran', 'QRIS')
                ->where('status_pembayaran', 'menunggu_konfirmasi_admin')
                ->where('status', '!=', 'dibatalkan')
                ->with(['items.toppings', 'paymentHistories'])
                ->orderBy('created_at')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function markAwaitingReview(Request $request, string $orderId): JsonResponse
    {
        abort_unless($request->user()?->role === 'kasir' || $request->user()?->role === 'pemilik', 403);

        $order = Order::query()->whereKey($orderId)->firstOrFail();
        if ($order->metode_pembayaran !== 'QRIS' || $order->status_pembayaran !== 'menunggu_pembayaran' || $order->status === 'dibatalkan') {
            return response()->json(['message' => 'Pembayaran QRIS ini tidak dapat diajukan untuk pemeriksaan.'], 409);
        }

        $updated = DB::transaction(function () use ($request, $orderId): bool {
            $lockedOrder = Order::query()->whereKey($orderId)->lockForUpdate()->first();
            if ($lockedOrder === null || $lockedOrder->metode_pembayaran !== 'QRIS' || $lockedOrder->status_pembayaran !== 'menunggu_pembayaran' || $lockedOrder->status === 'dibatalkan') {
                return false;
            }

            $lockedOrder->update(['status_pembayaran' => 'menunggu_konfirmasi_admin']);
            $lockedOrder->paymentHistories()->create([
                'status_sebelum' => 'menunggu_pembayaran',
                'status_sesudah' => 'menunggu_konfirmasi_admin',
                'aktor_id' => $request->user()->id,
                'aktor_nama' => $request->user()->name,
                'hasil_pemeriksaan' => 'Pelanggan menyatakan telah membayar; menunggu pemeriksaan kanal merchant.',
                'terjadi_pada' => now(),
            ]);

            return true;
        });

        if (! $updated) {
            return response()->json(['message' => 'Status pembayaran sudah berubah. Muat ulang pesanan.'], 409);
        }

        return response()->json(['message' => 'Pembayaran menunggu pemeriksaan admin.']);
    }

    public function confirm(Request $request, string $orderId, OrderOutbox $outbox, OrderPublisher $publisher): JsonResponse
    {
        abort_unless($request->user()?->role === 'pemilik', 403);
        $validated = $request->validate([
            'nominal_dikonfirmasi' => ['required', 'integer', 'min:1'],
            'hasil_pemeriksaan' => ['required', 'string'],
        ]);

        $result = DB::transaction(function () use ($request, $orderId, $validated, $outbox): array {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->first();
            if ($order === null) {
                return ['status' => 404];
            }
            if ($order->metode_pembayaran !== 'QRIS' || $order->status_pembayaran !== 'menunggu_konfirmasi_admin' || $order->status === 'dibatalkan') {
                return ['status' => 409];
            }
            if ((int) round((float) $order->total_harga) !== (int) $validated['nominal_dikonfirmasi']) {
                return ['status' => 422];
            }

            $order->update(['status_pembayaran' => 'lunas']);
            $order->paymentHistories()->create([
                'status_sebelum' => 'menunggu_konfirmasi_admin',
                'status_sesudah' => 'lunas',
                'nominal_dikonfirmasi' => (int) $validated['nominal_dikonfirmasi'],
                'aktor_id' => $request->user()->id,
                'aktor_nama' => $request->user()->name,
                'hasil_pemeriksaan' => $validated['hasil_pemeriksaan'],
                'terjadi_pada' => now(),
            ]);

            return ['status' => 200, 'outbox' => $outbox->recordCreated($order->load('items.toppings'), [
                'service' => 'pemilik',
                'id' => $request->user()->id,
                'name' => $request->user()->name,
            ])];
        });

        if ($result['status'] === 200) {
            $publisher->publish($result['outbox']);

            return response()->json(['message' => 'Pembayaran dikonfirmasi dan pesanan diteruskan ke Dapur.']);
        }

        return response()->json(['message' => match ($result['status']) {
            404 => 'Pesanan tidak ditemukan.',
            422 => 'Nominal pembayaran tidak sama dengan total pesanan.',
            default => 'Pembayaran sudah diproses atau tidak menunggu konfirmasi admin.',
        }], $result['status']);
    }

    public function reject(Request $request, string $orderId): JsonResponse
    {
        abort_unless($request->user()?->role === 'pemilik', 403);
        $validated = $request->validate(['hasil_pemeriksaan' => ['required', 'string']]);

        $rejected = DB::transaction(function () use ($request, $orderId, $validated): bool {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->first();
            if ($order === null || $order->metode_pembayaran !== 'QRIS' || $order->status_pembayaran !== 'menunggu_konfirmasi_admin' || $order->status === 'dibatalkan') {
                return false;
            }

            $order->update(['status_pembayaran' => 'ditolak']);
            $order->paymentHistories()->create([
                'status_sebelum' => 'menunggu_konfirmasi_admin',
                'status_sesudah' => 'ditolak',
                'aktor_id' => $request->user()->id,
                'aktor_nama' => $request->user()->name,
                'hasil_pemeriksaan' => $validated['hasil_pemeriksaan'],
                'terjadi_pada' => now(),
            ]);

            return true;
        });

        return $rejected
            ? response()->json(['message' => 'Pembayaran ditolak. Pesanan tidak diteruskan ke Dapur.'])
            : response()->json(['message' => 'Pembayaran sudah diproses atau tidak menunggu konfirmasi admin.'], 409);
    }
}
