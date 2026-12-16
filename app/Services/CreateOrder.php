<?php

namespace App\Services;

use App\Exceptions\IdempotencyConflict;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\OutboxMessage;
use App\Models\Topping;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrder
{
    /**
     * @param  array{nama_pelanggan: string, metode_pembayaran?: ?string, level_pedas?: int, catatan_pesanan?: ?string, items: array<int, array{kode_menu: string, jumlah: int, level_pedas?: int, catatan?: ?string, toppings?: array<int, array{topping_id: int, jumlah: int}>}>}  $validated
     * @return array{order: Order, outbox: ?OutboxMessage, created: bool}
     */
    public function handle(
        array $validated,
        string $source,
        OrderOutbox $outbox,
        ?string $externalOrderId = null,
        ?string $externalPayloadHash = null,
        ?array $actor = null,
    ): array {
        try {
            return DB::transaction(function () use ($validated, $source, $outbox, $externalOrderId, $externalPayloadHash, $actor): array {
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
                $menuCodes = collect($validated['items'])->pluck('kode_menu')->unique()->sort()->values();
                $menus = Menu::query()->whereIn('kode', $menuCodes)->orderBy('id')->lockForUpdate()->get()->keyBy('kode');
                $toppingIds = collect($validated['items'])->flatMap(
                    fn (array $item): array => array_column($item['toppings'] ?? [], 'topping_id'),
                )->unique()->sort()->values();
                $toppings = $toppingIds->isEmpty()
                    ? collect()
                    : Topping::query()->whereIn('id', $toppingIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $itemsPesanan = [];
                $totalHarga = 0.0;

                foreach ($validated['items'] as $item) {
                    $menu = $menus->get($item['kode_menu']);
                    if (! $menu || ! $menu->tersedia) {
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

                    if ($menu->stok !== null && $menu->stok < $jumlah) {
                        throw ValidationException::withMessages([
                            'items' => ['Stok '.$menu->nama_menu.' tinggal '.$menu->stok.', tidak cukup untuk '.$jumlah.'.'],
                        ]);
                    }

                    if ($menu->stok !== null) {
                        $menu->decrement('stok', $jumlah);
                    }

                    $levelPedas = (int) ($validated['level_pedas'] ?? $item['level_pedas'] ?? 0);
                    $biayaPedas = $levelPedas >= 4 ? 5000.0 : 0.0;
                    $hargaDasar = (float) $menu->harga;
                    $subtotal = $jumlah * ($hargaDasar + $biayaPedas);
                    $snapshotToppings = [];

                    foreach ($item['toppings'] ?? [] as $pilihanTopping) {
                        $topping = $toppings->get((int) $pilihanTopping['topping_id']);
                        $jumlahPerMenu = (int) $pilihanTopping['jumlah'];
                        $jumlahTotal = $jumlahPerMenu * $jumlah;

                        if (! $topping || ! $topping->aktif) {
                            throw ValidationException::withMessages([
                                'items' => ['Topping yang dipilih tidak tersedia.'],
                            ]);
                        }

                        if ($topping->pakai_stok && ($topping->stok === null || $topping->stok < $jumlahTotal)) {
                            throw ValidationException::withMessages([
                                'items' => ['Stok topping '.$topping->nama.' tidak cukup.'],
                            ]);
                        }

                        if ($topping->pakai_stok) {
                            $topping->decrement('stok', $jumlahTotal);
                        }

                        $hargaTopping = (float) $topping->harga;
                        $subtotalTopping = $hargaTopping * $jumlahTotal;
                        $subtotal += $subtotalTopping;
                        $snapshotToppings[] = [
                            'topping' => $topping,
                            'jumlah_per_menu' => $jumlahPerMenu,
                            'jumlah_total' => $jumlahTotal,
                            'harga' => $hargaTopping,
                            'subtotal' => $subtotalTopping,
                            'stok_dikurangi' => $topping->pakai_stok,
                        ];
                    }

                    $itemsPesanan[] = [
                        'menu_id' => $menu->id,
                        'nama_menu' => $menu->nama_menu,
                        'jumlah' => $jumlah,
                        'harga_satuan' => $hargaDasar,
                        'subtotal' => $subtotal,
                        'level_pedas' => $levelPedas,
                        'biaya_pedas' => $biayaPedas,
                        'catatan' => array_key_exists('catatan_pesanan', $validated) ? null : (trim((string) ($item['catatan'] ?? '')) ?: null),
                        'foto_menu_url' => $menu->foto_path ? asset('storage/'.ltrim($menu->foto_path, '/')) : null,
                        'toppings' => $snapshotToppings,
                    ];
                    $totalHarga += $subtotal;
                }

                $isExternal = $source !== 'lokal';
                $metodePembayaran = trim((string) ($validated['metode_pembayaran'] ?? ''));

                if ($isExternal) {
                    $metodePembayaran = 'QRIS';
                } elseif ($metodePembayaran === '') {
                    $metodePembayaran = 'tunai';
                } elseif (strtoupper($metodePembayaran) === 'QRIS') {
                    $metodePembayaran = 'QRIS';
                } elseif (strtolower($metodePembayaran) === 'tunai') {
                    $metodePembayaran = 'tunai';
                }

                $isQris = $metodePembayaran === 'QRIS';
                $paymentStatus = match (true) {
                    $isExternal => 'menunggu_konfirmasi_admin',
                    $isQris => 'menunggu_pembayaran',
                    default => 'lunas',
                };
                $order = Order::query()->create([
                    'daily_number' => $this->nextDailyNumber(),
                    'nama_pelanggan' => $validated['nama_pelanggan'],
                    'nama_menu' => implode(', ', array_column($itemsPesanan, 'nama_menu')),
                    'jumlah' => array_sum(array_column($itemsPesanan, 'jumlah')),
                    'harga' => $totalHarga,
                    'total_harga' => $totalHarga,
                    'metode_pembayaran' => $metodePembayaran !== '' ? $metodePembayaran : null,
                    'level_pedas' => $validated['level_pedas'] ?? null,
                    'catatan_pesanan' => trim((string) ($validated['catatan_pesanan'] ?? '')) ?: null,
                    'status_pembayaran' => $paymentStatus,
                    'status' => 'menunggu',
                    'sumber_pesanan' => $source,
                    'external_order_id' => $externalOrderId,
                    'external_payload_hash' => $externalPayloadHash,
                ]);

                foreach ($itemsPesanan as $itemPesanan) {
                    $toppingSnapshots = $itemPesanan['toppings'];
                    unset($itemPesanan['toppings']);
                    $orderItem = $order->items()->create($itemPesanan);

                    foreach ($toppingSnapshots as $toppingSnapshot) {
                        $orderItem->toppings()->create([
                            'topping_id' => $toppingSnapshot['topping']->id,
                            'nama_snapshot' => $toppingSnapshot['topping']->nama,
                            'jumlah' => $toppingSnapshot['jumlah_per_menu'],
                            'harga_satuan_snapshot' => $toppingSnapshot['harga'],
                            'subtotal_snapshot' => $toppingSnapshot['subtotal'],
                            'stok_dikurangi' => $toppingSnapshot['stok_dikurangi'],
                        ]);
                    }
                }

                $order->load('items.toppings');
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status_sesudah' => $order->status,
                    'aktor_layanan' => $source,
                    'aktor_id' => isset($actor['id']) ? (string) $actor['id'] : null,
                    'aktor_nama' => $actor['name'] ?? $source,
                    'terjadi_pada' => now(),
                ]);

                $order->paymentHistories()->create([
                    'status_sesudah' => $paymentStatus,
                    'aktor_id' => isset($actor['id']) ? (int) $actor['id'] : null,
                    'aktor_nama' => $actor['name'] ?? $source,
                    'hasil_pemeriksaan' => match ($paymentStatus) {
                        'menunggu_pembayaran' => 'Menunggu settlement pembayaran terverifikasi.',
                        'menunggu_konfirmasi_admin' => 'Kanal eksternal menyatakan pembayaran diterima; menunggu verifikasi Pemilik.',
                        default => 'Pembayaran tunai lokal mengikuti alur transaksi yang sudah berjalan.',
                    },
                    'terjadi_pada' => now(),
                ]);

                return [
                    'order' => $order,
                    'outbox' => $paymentStatus === 'lunas' ? $outbox->recordCreated($order, $actor) : null,
                    'created' => true,
                ];
            }, attempts: 3);
        } catch (QueryException $exception) {
            if ($externalOrderId === null || ! $this->isExternalOrderIdDuplicate($exception)) {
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

    /**
     * Nomor tampilan harian: MAX(daily_number) hari itu + 1, dilindungi baris penanda
     * per tanggal yang dikunci di transaksi yang sama. ID internal tidak berubah.
     */
    private function nextDailyNumber(): int
    {
        $timezone = (string) config('orders.daily_number_timezone', 'Asia/Jakarta');
        $today = now($timezone)->toDateString();

        // Pastikan baris penanda ada; insertOrIgnore aman bila dua transaksi berlomba.
        DB::table('daily_order_sequences')->insertOrIgnore([
            'tanggal' => $today,
            'last_number' => 0,
        ]);

        $sequence = DB::table('daily_order_sequences')
            ->where('tanggal', $today)
            ->lockForUpdate()
            ->first();

        $maxExisting = (int) Order::query()
            ->whereBetween('created_at', [
                now($timezone)->startOfDay()->utc(),
                now($timezone)->endOfDay()->utc(),
            ])
            ->max('daily_number');

        $next = max((int) ($sequence->last_number ?? 0), $maxExisting) + 1;

        DB::table('daily_order_sequences')
            ->where('tanggal', $today)
            ->update(['last_number' => $next]);

        return $next;
    }

    private function isExternalOrderIdDuplicate(QueryException $exception): bool
    {
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $message = $exception->getMessage();

        return ($driverCode === 1062 && str_contains($message, 'orders_source_external_id_unique'))
            || ($driverCode === 19 && str_contains($message, 'orders.sumber_pesanan, orders.external_order_id'));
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
