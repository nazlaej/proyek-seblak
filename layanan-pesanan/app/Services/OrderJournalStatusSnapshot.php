<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OutboxMessage;
use DateTimeInterface;
use InvalidArgumentException;
use Throwable;

class OrderJournalStatusSnapshot
{
    private const DEFAULT_PAGE_SIZE = 100;

    private const MAX_PAGE_SIZE = 500;

    /**
     * Read one page of the current order status snapshot.
     *
     * The cursor is only for traversing one complete scan. A new reconciliation
     * cycle must call this method without a cursor and read every page again.
     *
     * @return array{
     *     schema_version: int,
     *     exported_at: string,
     *     orders: list<array{
     *         order_id: int,
     *         order_created_event_id: ?string,
     *         status: string,
     *         alasan_pembatalan: ?string,
     *         sumber_pesanan: ?string,
     *         status_updated_at: ?string
     *     }>,
     *     pagination: array{limit: int, next_cursor: ?int, has_more: bool}
     * }
     */
    public function getPage(?int $afterOrderId = null, int $limit = self::DEFAULT_PAGE_SIZE): array
    {
        if ($afterOrderId !== null && $afterOrderId < 0) {
            throw new InvalidArgumentException('Cursor pesanan tidak boleh negatif.');
        }

        if ($limit < 1 || $limit > self::MAX_PAGE_SIZE) {
            throw new InvalidArgumentException('Batas halaman harus berada di antara 1 dan 500.');
        }

        $orders = Order::query()
            ->select(['id', 'status', 'alasan_pembatalan', 'sumber_pesanan', 'updated_at'])
            ->when($afterOrderId !== null, fn ($query) => $query->where('id', '>', $afterOrderId))
            ->orderBy('id')
            ->limit($limit + 1)
            ->get();

        $hasMore = $orders->count() > $limit;
        $orders = $orders->take($limit)->values();
        $invalidOrderIds = $orders
            ->filter(fn (Order $order): bool => ! $this->hasValidUpdatedAt($order))
            ->pluck('id')
            ->implode(', ');

        if ($invalidOrderIds !== '') {
            throw new InvalidArgumentException('Snapshot tidak dapat dibuat karena updated_at kosong atau tidak valid untuk pesanan: '.$invalidOrderIds);
        }

        $createdEvents = collect();

        if ($orders->isNotEmpty()) {
            $createdEvents = OutboxMessage::query()
                ->where('aggregate_type', 'order')
                ->where('event_name', 'order.created')
                ->whereIn('aggregate_id', $orders->pluck('id')->map(fn (int $orderId): string => (string) $orderId))
                ->orderBy('id')
                ->get(['aggregate_id', 'event_id'])
                ->unique('aggregate_id')
                ->keyBy('aggregate_id');
        }

        $snapshotOrders = $orders->map(function (Order $order) use ($createdEvents): array {
            return [
                'order_id' => $order->id,
                'order_created_event_id' => $createdEvents->get((string) $order->id)?->event_id,
                'status' => $order->status,
                'alasan_pembatalan' => $order->alasan_pembatalan,
                'sumber_pesanan' => $order->sumber_pesanan,
                'status_updated_at' => $order->updated_at?->toISOString(),
            ];
        })->all();

        return [
            'schema_version' => 1,
            'exported_at' => now()->toISOString(),
            'orders' => $snapshotOrders,
            'pagination' => [
                'limit' => $limit,
                'next_cursor' => $hasMore ? (int) $orders->last()->id : null,
                'has_more' => $hasMore,
            ],
        ];
    }

    private function hasValidUpdatedAt(Order $order): bool
    {
        try {
            return $order->updated_at instanceof DateTimeInterface;
        } catch (Throwable) {
            return false;
        }
    }
}
