<?php

namespace App\Services;

use Illuminate\Support\Str;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class KitchenStatusPublisher
{
    public function publish(int $orderId, string $status, object $actor): string
    {
        $connection = new AMQPStreamConnection(config('rabbitmq.host'), config('rabbitmq.port'), config('rabbitmq.user'), config('rabbitmq.password'), config('rabbitmq.vhost'));
        try {
            $channel = $connection->channel();
            $channel->exchange_declare('seblak.commands', 'topic', false, true, false);
            $commandId = (string) Str::uuid();
            $message = new AMQPMessage(json_encode([
                'event' => 'order.status_update_requested', 'command_id' => $commandId, 'order_id' => $orderId, 'status' => $status,
                'actor' => ['id' => $actor->getAuthIdentifier(), 'name' => $actor->name],
                'occurred_at' => now()->toISOString(),
            ], JSON_THROW_ON_ERROR), ['content_type' => 'application/json', 'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT, 'message_id' => $commandId, 'type' => 'order.status_update_requested']);
            $channel->confirm_select();
            $returned = null;
            $channel->set_return_listener(function ($replyCode, $replyText) use (&$returned): void {
                $returned = "RabbitMQ menolak perintah ({$replyCode}): {$replyText}";
            });
            $channel->basic_publish($message, 'seblak.commands', 'order.status_update_requested', true);
            $channel->wait_for_pending_acks_returns();
            if ($returned !== null) {
                throw new \RuntimeException($returned);
            }
            $channel->close();

            return $commandId;
        } finally {
            if ($connection->isConnected()) {
                $connection->close();
            }
        }
    }
}
