<?php

namespace App\Services;

use App\Exceptions\IdempotencyConflict;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OutboxMessage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrder
{
    /**
     * @param  array{nama_pelanggan: string, metode_pembayaran?: ?string, items: array<int, array{kode_menu: string, jumlah: int}>}  $validated
     * @return array{order: Order, outbox: OutboxMessage}
     */
    public function handle(
        array $validated,
        string $source,
        OrderOutbox $outbox,
        ?string $externalOrderId = null,
        ?string $externalPayloadHash = null,
    ): array {
        try {
            return DB::transaction(function () use ($validated, $source, $outbox, $externalOrderId, $externalPayloadHash): array {
                if ($externalOrderId !== null) {
                    $existing = Order::query()
                        ->where('sumber_pesanan', $source)
                        ->where('external_order_id', $externalOrderId)
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {
                        return $this->existingOrderResult($existing, $externalPayloadHash);
                    }
                }
                $itemsPesanan = [];
                $totalHarga = 0;

                foreach ($validated['items'] as $item) {
                    $menu = Menu::query()
                        ->where('kode', $item['kode_menu'])
                        ->where('tersedia', true)
                        ->lockForUpdate()
                        ->first();

                    if (! $menu) {
                        throw ValidationException::withMessages([
                            'items' => ['Menu dengan kode '.$item['kode_menu'].' tidak tersedia.'],
                        ]);
                    }

                    $jumlah = (int) $item['jumlah'];
                    if ($menu->stok < $jumlah) {
                        throw ValidationException::withMessages([
                            'items' => ['Stok '.$menu->nama_menu.' tinggal '.$menu->stok.', tidak cukup untuk '.$jumlah.'.'],
                        ]);
                    }

                    $menu->decrement('stok', $jumlah);
                    $harga = (float) $menu->harga;
                    $subtotal = $jumlah * $harga;
                    $itemsPesanan[] = [
                        'menu_id' => $menu->id,
                        'nama_menu' => $menu->nama_menu,
                        'jumlah' => $jumlah,
                        'harga_satuan' => $harga,
                        'subtotal' => $subtotal,
                    ];
                    $totalHarga += $subtotal;
                }

                $order = Order::query()->create([
                    'nama_pelanggan' => $validated['nama_pelanggan'],
                    'nama_menu' => implode(', ', array_column($itemsPesanan, 'nama_menu')),
                    'jumlah' => array_sum(array_column($itemsPesanan, 'jumlah')),
                    'harga' => $totalHarga,
                    'total_harga' => $totalHarga,
                    'metode_pembayaran' => $validated['metode_pembayaran'] ?? null,
                    'status' => 'diterima',
                    'sumber_pesanan' => $source,
                    'external_order_id' => $externalOrderId,
                    'external_payload_hash' => $externalPayloadHash,
                ]);

                foreach ($itemsPesanan as $itemPesanan) {
                    $order->items()->create($itemPesanan);
                }

                $order->load('items');

                return [
                    'order' => $order,
                    'outbox' => $outbox->recordCreated($order),
                    'created' => true,
                ];
            });
        } catch (QueryException $exception) {
            if ($externalOrderId === null) {
                throw $exception;
            }

            $existing = Order::query()
                ->where('sumber_pesanan', $source)
                ->where('external_order_id', $externalOrderId)
                ->first();

            if (! $existing) {
                throw $exception;
            }

            return $this->existingOrderResult($existing, $externalPayloadHash);
        }
    }

    private function existingOrderResult(Order $order, ?string $payloadHash): array
    {
        if (! is_string($payloadHash) || ! is_string($order->external_payload_hash) || ! hash_equals($order->external_payload_hash, $payloadHash)) {
            throw new IdempotencyConflict;
        }

        return [
            'order' => $order->load('items'),
            'outbox' => null,
            'created' => false,
        ];
    }
}
