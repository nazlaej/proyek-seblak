<?php

namespace App\Services;

use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\OutboxMessage;
use Illuminate\Support\Str;

class OrderOutbox
{
    /** Catat event dalam transaksi pemanggil yang sama dengan perubahan pesanan. */
    public function recordCreated(Order $order, ?array $actor = null): OutboxMessage
    {
        $order->loadMissing('items.toppings');
        $eventId = (string) Str::uuid();
        $event = new OrderCreated($order->toArray());

        return OutboxMessage::create([
            'event_id' => $eventId,
            'event_name' => 'order.created',
            'aggregate_type' => 'order',
            'aggregate_id' => (string) $order->id,
            'payload' => [
                'event_id' => $eventId,
                'event' => 'order.created',
                'data' => $event->order,
                'actor' => $actor,
                'occurred_at' => now()->toISOString(),
            ],
        ]);
    }

    /** Record a status change in the same transaction as the order update. */
    public function recordStatusChanged(Order $order, string $previousStatus, ?array $actor = null): OutboxMessage
    {
        $order->loadMissing('items.toppings');
        $eventId = (string) Str::uuid();
        $createdEventId = OutboxMessage::query()
            ->where('aggregate_type', 'order')
            ->where('aggregate_id', (string) $order->id)
            ->where('event_name', 'order.created')
            ->orderBy('id')
            ->value('event_id');

        return OutboxMessage::query()->create([
            'event_id' => $eventId,
            'event_name' => 'order.status_changed',
            'aggregate_type' => 'order',
            'aggregate_id' => (string) $order->id,
            'payload' => [
                'event_id' => $eventId,
                'event' => 'order.status_changed',
                'order_created_event_id' => $createdEventId,
                'previous_status' => $previousStatus,
                'status' => $order->status,
                'alasan_pembatalan' => $order->alasan_pembatalan,
                'actor' => $actor,
                'data' => $order->toArray(),
                'occurred_at' => now()->toISOString(),
            ],
        ]);
    }
}
