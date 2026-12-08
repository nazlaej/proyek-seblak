<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\OutboxMessage;
use App\Support\ConsumerDeadline;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ProcessKitchenStatusCommand
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function process(
        array $payload,
        OrderOutbox $outbox,
        ?ConsumerDeadline $handlerDeadline = null,
        ?ConsumerDeadline $databaseDeadline = null,
    ): ?OutboxMessage {
        $commandId = $payload['command_id'] ?? null;
        $orderId = $payload['order_id'] ?? null;
        $expectedStatus = $payload['expected_status'] ?? null;
        $newStatus = $payload['status'] ?? null;
        $actor = $payload['actor'] ?? null;
        $occurredAt = $payload['occurred_at'] ?? null;

        if (($payload['event'] ?? null) !== 'order.status_update_requested'
            || ! is_string($commandId)
            || ! Str::isUuid($commandId)
            || ! is_int($orderId)
            || $orderId < 1
            || ! is_string($expectedStatus)
            || ! in_array($expectedStatus, ['menunggu', 'diterima', 'dimasak'], true)
            || ! is_string($newStatus)
            || ! is_array($actor)
            || (isset($actor['id']) && ! is_int($actor['id']) && ! is_string($actor['id']))
            || (isset($actor['name']) && ! is_string($actor['name']))
            || ! is_string($occurredAt)
            || trim($occurredAt) === ''
            || ! $this->isValidTimestamp($occurredAt)) {
            throw new \InvalidArgumentException('Perintah status dapur tidak valid.');
        }

        $allowedTransitions = ['menunggu' => 'diterima', 'diterima' => 'dimasak', 'dimasak' => 'siap'];
        if (($allowedTransitions[$expectedStatus] ?? null) !== $newStatus) {
            throw new \DomainException('Transisi status pesanan tidak valid.');
        }

        return DB::transaction(function () use ($commandId, $orderId, $expectedStatus, $newStatus, $actor, $outbox, $handlerDeadline, $databaseDeadline): ?OutboxMessage {
            $this->assertDeadlines($handlerDeadline, $databaseDeadline);
            if (OrderStatusHistory::query()->where('command_id', $commandId)->exists()) {
                return null;
            }

            $this->assertDeadlines($handlerDeadline, $databaseDeadline);
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $this->assertDeadlines($handlerDeadline, $databaseDeadline);
            if ($order->status !== $expectedStatus) {
                throw new \DomainException('Status pesanan telah berubah; perintah Dapur ditolak.');
            }

            $order->update(['status' => $newStatus]);
            $this->assertDeadlines($handlerDeadline, $databaseDeadline);
            $order->load('items.toppings');
            $this->assertDeadlines($handlerDeadline, $databaseDeadline);
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status_sebelum' => $expectedStatus,
                'status_sesudah' => $newStatus,
                'aktor_layanan' => 'dapur',
                'aktor_id' => isset($actor['id']) ? (string) $actor['id'] : null,
                'aktor_nama' => $actor['name'] ?? null,
                'command_id' => $commandId,
                'terjadi_pada' => now(),
            ]);
            $this->assertDeadlines($handlerDeadline, $databaseDeadline);

            $event = $outbox->recordStatusChanged($order, $expectedStatus, [
                'service' => 'dapur',
                'id' => $actor['id'] ?? null,
                'name' => $actor['name'] ?? null,
            ]);
            $this->assertDeadlines($handlerDeadline, $databaseDeadline);

            return $event;
        }, attempts: 3);
    }

    private function assertDeadlines(?ConsumerDeadline $handlerDeadline, ?ConsumerDeadline $databaseDeadline): void
    {
        $handlerDeadline?->throwIfExpired();
        $databaseDeadline?->throwIfExpired();
    }

    private function isValidTimestamp(string $timestamp): bool
    {
        try {
            Carbon::parse($timestamp);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
