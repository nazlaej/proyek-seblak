<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use JsonException;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

class ConsumeKitchenStatusCommands extends Command
{
    protected $signature = 'pesanan:consume-kitchen-status';

    protected $description = 'Menerima perintah perubahan status dari layanan Dapur';

    public function handle(OrderOutbox $outbox, OrderPublisher $publisher): int
    {
        $connection = new AMQPStreamConnection(
            config('rabbitmq.host'), config('rabbitmq.port'), config('rabbitmq.user'), config('rabbitmq.password'), config('rabbitmq.vhost'),
        );
        $channel = $connection->channel();
        $channel->exchange_declare('seblak.commands', 'topic', false, true, false);
        $channel->queue_declare('pesanan.kitchen-status', false, true, false, false);
        $channel->queue_bind('pesanan.kitchen-status', 'seblak.commands', 'order.status_update_requested');
        $channel->basic_qos(null, 1, null);
        $channel->basic_consume('pesanan.kitchen-status', '', false, false, false, false,
            function (AMQPMessage $message) use ($outbox, $publisher): void {
                try {
                    $payload = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
                    if (! is_array($payload)) {
                        throw new \InvalidArgumentException('Perintah status dapur tidak valid.');
                    }
                    $commandId = $payload['command_id'] ?? null;
                    $orderId = $payload['order_id'] ?? null;
                    $statusBaru = $payload['status'] ?? null;
                    $actor = $payload['actor'] ?? null;
                    $occurredAt = $payload['occurred_at'] ?? null;
                    if (! is_array($payload)
                        || ($payload['event'] ?? null) !== 'order.status_update_requested'
                        || ! is_string($commandId)
                        || ! Str::isUuid($commandId)
                        || ! is_int($orderId)
                        || $orderId < 1
                        || ! in_array($statusBaru, ['diterima', 'dimasak', 'siap'], true)
                        || ! is_array($actor)
                        || (isset($actor['id']) && ! is_int($actor['id']) && ! is_string($actor['id']))
                        || (isset($actor['name']) && ! is_string($actor['name']))
                        || ! is_string($occurredAt)
                        || trim($occurredAt) === ''
                        || ! $this->isValidTimestamp($occurredAt)) {
                        throw new \InvalidArgumentException('Perintah status dapur tidak valid.');
                    }

                    $result = DB::transaction(function () use ($commandId, $orderId, $statusBaru, $payload, $outbox): ?array {
                        if (OrderStatusHistory::query()->where('command_id', $commandId)->exists()) {
                            return null;
                        }
                        $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
                        $allowed = ['menunggu' => 'diterima', 'diterima' => 'dimasak', 'dimasak' => 'siap'];
                        if (($allowed[$order->status] ?? null) !== $statusBaru) {
                            throw new \DomainException('Transisi status pesanan tidak valid.');
                        }
                        $previous = $order->status;
                        $order->update(['status' => $statusBaru]);
                        $order->load('items.toppings');
                        $actor = is_array($payload['actor'] ?? null) ? $payload['actor'] : [];
                        OrderStatusHistory::query()->create([
                            'order_id' => $order->id, 'status_sebelum' => $previous, 'status_sesudah' => $statusBaru,
                            'aktor_layanan' => 'dapur', 'aktor_id' => isset($actor['id']) ? (string) $actor['id'] : null,
                            'aktor_nama' => $actor['name'] ?? null, 'command_id' => $commandId,
                            'terjadi_pada' => now(),
                        ]);

                        return ['order' => $order, 'event' => $outbox->recordStatusChanged($order, $previous, [
                            'service' => 'dapur', 'id' => $actor['id'] ?? null, 'name' => $actor['name'] ?? null,
                        ])];
                    }, attempts: 3);

                    if ($result !== null) {
                        $publisher->publish($result['event']);
                    }
                    $message->ack();
                } catch (\InvalidArgumentException|\DomainException|ModelNotFoundException|JsonException $exception) {
                    report($exception);
                    $message->nack(false, false);
                } catch (Throwable $exception) {
                    report($exception);
                    $message->nack(false, true);
                }
            });

        $this->info('Menunggu perintah perubahan status Dapur.');
        while ($channel->is_consuming()) {
            $channel->wait();
        }
        $channel->close();
        $connection->close();

        return self::SUCCESS;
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
